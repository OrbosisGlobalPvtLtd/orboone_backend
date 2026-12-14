<?php

namespace App\Services\HRMS\Attendance;

use App\Enums\LeaveBucket;
use App\Models\HRMS\Attendance\AttendanceM;
use App\Models\HRMS\Employee\EmployeeM;
use App\Models\HRMS\Leave\LeaveAllocationM;
use App\Models\HRMS\Leave\LeaveBalanceTransactionM;
use App\Models\HRMS\Leave\LeaveRequestDateM;
use App\Models\HRMS\Leave\LeaveRequestM;
use App\Models\HRMS\Leave\LeaveTypeM;
use App\Services\HRMS\Employee\EmployeeEligibilityS;
use App\Services\HRMS\Leave\CompOffService;
use App\Services\HRMS\Leave\LeaveBalanceMovementService;
use App\Services\HRMS\Leave\LeaveBalanceService;
use App\Services\HRMS\Leave\LeaveMonthlyBalanceService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AttendanceLeaveOverrideService
{
    public function __construct(
        private LeaveBalanceService $balanceService,
        private LeaveBalanceMovementService $movementService,
        private AttendanceSyncFromLeaveService $syncFromLeaveService,
        private EmployeeEligibilityS $eligibilityService,
    ) {
    }

    /**
     * Return available leave balances as of the attendance date's month.
     */
    public function monthBalanceSummary(EmployeeM $employee, string $attDateStr): array
    {
        $date = Carbon::parse($attDateStr, AttendanceRuleResolverService::TIMEZONE);
        $year = (int) $date->year;
        $month = (int) $date->month;
        $monthEnd = $date->copy()->endOfMonth()->toDateString();

        $allocation = LeaveAllocationM::query()
            ->where('employee_id', $employee->id)
            ->where('year', $year)
            ->first();

        $isUnpaidIntern = $this->eligibilityService->isUnpaidIntern($employee);

        if (! $allocation) {
            return [
                'year' => $year,
                'month' => $month,
                'month_label' => $date->format('M Y'),
                'comp_off' => 0.0,
                'pl' => 0.0,
                'sl' => 0.0,
                'total_paid' => 0.0,
                'has_allocation' => false,
                'is_ledger_backed' => false,
                'is_unpaid_intern' => $isUnpaidIntern,
            ];
        }

        if ($allocation->isLedgerBacked()) {
            $pl = $this->ledgerBalanceUpToMonth($allocation, LeaveBucket::PL, $year, $month, $monthEnd);
            $sl = $this->ledgerBalanceUpToMonth($allocation, LeaveBucket::SL, $year, $month, $monthEnd);
            $compOff = max(0.0, (float) app(CompOffService::class)->availableLedgerBalanceForDate($employee, $date));
        } else {
            $central = $this->balanceService->getCentralBalance($employee, $date->copy()->endOfMonth());
            $pl = max(0.0, (float) ($central['paid_remaining'] ?? $allocation->paid_remaining ?? 0));
            $sl = max(0.0, (float) ($central['sick_remaining'] ?? $allocation->sick_remaining ?? 0));
            $compOff = max(0.0, (float) app(CompOffService::class)->availableLedgerBalanceForDate($employee, $date));
        }

        return [
            'year' => $year,
            'month' => $month,
            'month_label' => $date->format('M Y'),
            'comp_off' => round($compOff, 2),
            'pl' => round($pl, 2),
            'sl' => round($sl, 2),
            'total_paid' => round($compOff + $pl + $sl, 2),
            'has_allocation' => true,
            'is_ledger_backed' => $allocation->isLedgerBacked(),
            'is_unpaid_intern' => $isUnpaidIntern,
        ];
    }

    /**
     * Create/link an approved LeaveRequest from HR's Edit Attendance -> Leave override.
     */
    public function applyLeaveOverride(
        AttendanceM $attendance,
        EmployeeM $employee,
        string $attDateStr,
        string $reason,
        string $leaveMode = 'deduct_balance',
        ?int $actorId = null,
        float $daysToCover = 1.0
    ): ?LeaveRequestM {
        if ($this->eligibilityService->isUnpaidIntern($employee)) {
            $attendance->update(['is_lwp' => false, 'lwp_reason' => null]);
            $this->stampAdminOverrideMetadata($attendance, $reason, $actorId);
            return null;
        }

        $daysToCover = ($daysToCover <= 0.5) ? 0.5 : 1.0;
        $isHalfDay = ($daysToCover === 0.5);
        $date = Carbon::parse($attDateStr, AttendanceRuleResolverService::TIMEZONE);
        $year = (int) $date->year;
        $month = (int) $date->month;

        return DB::transaction(function () use ($attendance, $employee, $attDateStr, $date, $year, $month, $reason, $leaveMode, $actorId, $daysToCover, $isHalfDay): LeaveRequestM {
            $isCompanyGrant = ($leaveMode === 'company_grant');

            // 1. If attendance already has a linked approved LeaveRequest, handle idempotently.
            if ($attendance->leave_request_id) {
                $linked = LeaveRequestM::find($attendance->leave_request_id);
                if ($linked && $linked->status === 'approved') {
                    if ($linked->applied_from !== 'admin_override') {
                        $this->stampAdminOverrideMetadata($attendance, $reason, $actorId);
                        return $linked;
                    }

                    $wasCompanyGrant = LeaveBalanceTransactionM::query()
                        ->where('leave_request_id', $linked->id)
                        ->where('transaction_type', 'adjustment')
                        ->where('amount', '>', 0)
                        ->exists()
                        || LeaveRequestDateM::query()
                            ->where('leave_request_id', $linked->id)
                            ->where('remarks', 'like', 'Company granted%')
                            ->exists();

                    $sameDate = Carbon::parse($linked->start_date)->toDateString() === $attDateStr;
                    $sameDays = abs((float) $linked->requested_days - $daysToCover) < 0.01;
                    if ($sameDate && $sameDays && $wasCompanyGrant === $isCompanyGrant) {
                        $linked->update(['reason' => $reason, 'hr_note' => $reason]);
                        $this->stampAdminOverrideMetadata($attendance, $reason, $actorId);
                        return $linked;
                    }

                    // Mode or date changed on an admin_override leave -> reverse old one cleanly first.
                    $this->reverseLeaveOverrideIfNeeded($attendance, $reason, $actorId);
                    $attendance->refresh();
                }
            }

            // 2. Guard: reuse existing approved leave request for this date if already present.
            $existingDateRow = LeaveRequestDateM::query()
                ->where('employee_id', $employee->id)
                ->whereDate('leave_date', $attDateStr)
                ->whereHas('leaveRequest', fn ($q) => $q->where('status', 'approved'))
                ->with('leaveRequest')
                ->first();

            if ($existingDateRow && $existingDateRow->leaveRequest) {
                $this->syncFromLeaveService->syncSingleLeaveDate($existingDateRow->leaveRequest, $existingDateRow, $actorId);
                $this->stampAdminOverrideMetadata($attendance, $reason, $actorId);
                return $existingDateRow->leaveRequest;
            }

            $allocation = LeaveAllocationM::query()
                ->where('employee_id', $employee->id)
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            if (! $allocation) {
                $allocation = $this->balanceService->allocationForRead($employee, $date);
            }

            $usedCompOff = 0.0;
            $usedPl = 0.0;
            $usedSl = 0.0;
            $usedLwp = 0.0;

            if ($isCompanyGrant) {
                $usedPl = $daysToCover;
            } else {
                $summary = $this->monthBalanceSummary($employee, $attDateStr);
                $remaining = $daysToCover;

                if ($summary['comp_off'] > 0 && $remaining > 0) {
                    $usable = $this->usableHalfUnit((float) $summary['comp_off']);
                    $take = min($remaining, $usable);
                    $usedCompOff = round($take, 2);
                    $remaining = round($remaining - $take, 2);
                }
                if ($summary['pl'] > 0 && $remaining > 0) {
                    $usable = $this->usableHalfUnit((float) $summary['pl']);
                    $take = min($remaining, $usable);
                    $usedPl = round($take, 2);
                    $remaining = round($remaining - $take, 2);
                }
                if ($summary['sl'] > 0 && $remaining > 0) {
                    $usable = $this->usableHalfUnit((float) $summary['sl']);
                    $take = min($remaining, $usable);
                    $usedSl = round($take, 2);
                    $remaining = round($remaining - $take, 2);
                }
                if ($remaining > 0) {
                    $usedLwp = round($remaining, 2);
                }
            }

            $leaveTypeCode = 'paid_leave';
            if ($usedLwp >= $daysToCover) {
                $leaveTypeCode = 'lwp';
            } elseif ($usedCompOff > 0 && $usedPl == 0.0 && $usedSl == 0.0) {
                $leaveTypeCode = 'comp_off';
            } elseif ($usedSl > 0 && $usedPl == 0.0 && $usedCompOff == 0.0) {
                $leaveTypeCode = 'sick_leave';
            }

            $leaveType = LeaveTypeM::where('code', $leaveTypeCode)->first()
                ?: LeaveTypeM::where('code', 'paid_leave')->first();

            $leaveRequest = LeaveRequestM::create([
                'employee_id' => $employee->id,
                'user_id' => $attendance->user_id ?: $employee->user_id,
                'leave_type_id' => $leaveType?->id ?? 1,
                'reporting_manager_employee_id' => $employee->reporting_manager_employee_id,
                'start_date' => $attDateStr,
                'end_date' => $attDateStr,
                'requested_days' => $daysToCover,
                'deducted_days' => $daysToCover,
                'is_half_day' => $isHalfDay,
                'half_day_type' => $isHalfDay ? 'second_half' : null,
                'reason' => $reason,
                'status' => 'approved',
                'approval_level' => 'hr_approved',
                'hr_approved_by' => $actorId,
                'hr_approved_at' => now(),
                'approved_by_user_id' => $actorId,
                'approved_at' => now(),
                'hr_note' => $reason,
                'applied_from' => 'admin_override',
                'paid_days' => $usedPl,
                'sick_days' => $usedSl,
                'comp_off_days' => $usedCompOff,
                'lwp_days' => $usedLwp,
                'auto_converted_to_lwp' => (! $isCompanyGrant && $usedLwp > 0) ? 1 : 0,
                'attendance_synced' => 1,
            ]);

            $dateRow = LeaveRequestDateM::create([
                'leave_request_id' => $leaveRequest->id,
                'employee_id' => $employee->id,
                'leave_date' => $attDateStr,
                'day_name' => $date->format('l'),
                'is_working_day' => 1,
                'is_weekoff' => 0,
                'is_holiday' => 0,
                'is_sandwich_day' => 0,
                'deduct_as_leave' => 1,
                'leave_type_code' => $leaveTypeCode,
                'paid_day' => $usedPl,
                'sick_day' => $usedSl,
                'comp_off_day' => $usedCompOff,
                'lwp_day' => $usedLwp,
                'remarks' => $isCompanyGrant ? 'Company granted paid leave (Admin Override)' : 'HR Attendance Override',
            ]);

            if ($allocation && $allocation->exists) {
                if ($allocation->isLedgerBacked()) {
                    if ($isCompanyGrant) {
                        $grantAmt = number_format($daysToCover, 6, '.', '');
                        $this->movementService->adjustment(
                            $allocation,
                            LeaveBucket::PL,
                            $year,
                            $grantAmt,
                            $attDateStr,
                            (string) Str::uuid(),
                            "Company granted paid leave: {$reason}",
                            $actorId,
                            'manual',
                            $leaveRequest->id
                        );
                        $this->movementService->debit(
                            $allocation,
                            LeaveBucket::PL,
                            $leaveRequest->id,
                            $year,
                            $month,
                            $grantAmt,
                            $attDateStr,
                            $actorId,
                            'manual',
                            "Company granted paid leave debit"
                        );
                    } else {
                        if ($usedCompOff > 0) {
                            app(CompOffService::class)->consume(
                                $employee,
                                number_format($usedCompOff, 6, '.', ''),
                                (int) $leaveRequest->id,
                                $actorId
                            );
                            $allocation->refresh();
                        }
                        $bucketDebits = [
                            [LeaveBucket::PL, $usedPl],
                            [LeaveBucket::SL, $usedSl],
                        ];
                        foreach ($bucketDebits as [$bucket, $amt]) {
                            if ($amt > 0) {
                                $this->movementService->debit(
                                    $allocation,
                                    $bucket,
                                    $leaveRequest->id,
                                    $year,
                                    $month,
                                    number_format($amt, 6, '.', ''),
                                    $attDateStr,
                                    $actorId,
                                    'manual',
                                    "Attendance override leave debit: {$reason}"
                                );
                            }
                        }
                    }
                } elseif (! $isCompanyGrant) {
                    $allocation->paid_used = (float) $allocation->paid_used + $usedPl;
                    $allocation->sick_used = (float) $allocation->sick_used + $usedSl;
                    $allocation->comp_off_used = (float) $allocation->comp_off_used + $usedCompOff;
                    $allocation->lwp_used = (float) $allocation->lwp_used + $usedLwp;
                    $allocation->total_used = (float) $allocation->total_used + ($usedPl + $usedSl + $usedCompOff);
                    $allocation->paid_remaining = max(0.0, (float) $allocation->paid_remaining - $usedPl);
                    $allocation->sick_remaining = max(0.0, (float) $allocation->sick_remaining - $usedSl);
                    $allocation->comp_off_remaining = max(0.0, (float) $allocation->comp_off_remaining - $usedCompOff);
                    $allocation->total_remaining = max(0.0, (float) $allocation->paid_remaining + (float) $allocation->sick_remaining + (float) $allocation->comp_off_remaining);
                    $allocation->save();
                }
            }

            $this->syncFromLeaveService->syncSingleLeaveDate($leaveRequest, $dateRow, $actorId);
            $this->stampAdminOverrideMetadata($attendance, $reason, $actorId);
            app(LeaveMonthlyBalanceService::class)->refreshEmployeeMonth($employee, $year, $month);

            return $leaveRequest;
        });
    }

    /**
     * Reverse a linked leave request when HR changes an attendance away from Leave.
     */
    public function reverseLeaveOverrideIfNeeded(AttendanceM $attendance, string $reason, ?int $actorId = null): void
    {
        if (! $attendance->leave_request_id) {
            return;
        }

        $leaveRequest = LeaveRequestM::find($attendance->leave_request_id);
        if (! $leaveRequest) {
            $attendance->update(['leave_request_id' => null]);
            return;
        }

        DB::transaction(function () use ($leaveRequest, $reason, $actorId): void {
            $year = Carbon::parse($leaveRequest->start_date)->year;
            $allocation = LeaveAllocationM::query()
                ->where('employee_id', $leaveRequest->employee_id)
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            $debits = LeaveBalanceTransactionM::query()
                ->where('leave_request_id', $leaveRequest->id)
                ->where('transaction_type', 'leave_debit')
                ->get();

            foreach ($debits as $debit) {
                $this->movementService->reverse((int) $debit->id, $actorId, "Attendance updated by HR: {$reason}");
            }

            // If this was a company_grant (+1.0 adjustment), reverse that credit as well.
            $grantCredits = LeaveBalanceTransactionM::query()
                ->where('leave_request_id', $leaveRequest->id)
                ->where('transaction_type', 'adjustment')
                ->where('amount', '>', 0)
                ->get();

            foreach ($grantCredits as $credit) {
                $creditAlloc = $allocation ?: LeaveAllocationM::find($credit->leave_allocation_id);
                if ($creditAlloc && $creditAlloc->isLedgerBacked()) {
                    $this->movementService->adjustment(
                        $creditAlloc,
                        LeaveBucket::from($credit->bucket),
                        (int) $credit->period_year,
                        bcsub('0', (string) $credit->amount, 6),
                        (string) $credit->effective_date,
                        (string) Str::uuid(),
                        "Reversed company granted paid leave: {$reason}",
                        $actorId,
                        'manual'
                    );
                }
            }

            $wasNonLedgerCompanyGrant = LeaveRequestDateM::query()
                ->where('leave_request_id', $leaveRequest->id)
                ->where('remarks', 'like', 'Company granted%')
                ->exists();

            if ($allocation) {
                $compOffDays = (float) ($leaveRequest->comp_off_days ?? 0);
                if ($compOffDays > 0) {
                    $empForRefund = EmployeeM::find($leaveRequest->employee_id);
                    if ($empForRefund) {
                        app(CompOffService::class)->refund(
                            $empForRefund,
                            number_format($compOffDays, 6, '.', ''),
                            (int) $leaveRequest->id,
                            $actorId
                        );
                        $allocation->refresh();
                    }
                }

                if (! $allocation->isLedgerBacked() && ! $wasNonLedgerCompanyGrant) {
                    $plDays = (float) ($leaveRequest->paid_days ?? 0);
                    $slDays = (float) ($leaveRequest->sick_days ?? 0);
                    $lwpDays = (float) ($leaveRequest->lwp_days ?? 0);

                    $allocation->paid_used = max(0.0, (float) $allocation->paid_used - $plDays);
                    $allocation->sick_used = max(0.0, (float) $allocation->sick_used - $slDays);
                    $allocation->lwp_used = max(0.0, (float) $allocation->lwp_used - $lwpDays);
                    $allocation->total_used = max(0.0, (float) $allocation->total_used - ($plDays + $slDays + $compOffDays));

                    $allocation->paid_remaining = (float) $allocation->paid_remaining + $plDays;
                    $allocation->sick_remaining = (float) $allocation->sick_remaining + $slDays;
                    $allocation->total_remaining = max(0.0, (float) $allocation->paid_remaining + (float) $allocation->sick_remaining + (float) $allocation->comp_off_remaining);
                    $allocation->save();
                }
            }

            $leaveRequest->update([
                'status' => 'cancelled',
                'cancelled_by_user_id' => $actorId,
                'cancelled_at' => now(),
                'cancel_reason' => "Attendance updated by HR: {$reason}",
            ]);

            $this->syncFromLeaveService->reverseLeaveSync($leaveRequest, $actorId);
            if ($employee = EmployeeM::find($leaveRequest->employee_id)) {
                $month = Carbon::parse($leaveRequest->start_date)->month;
                app(LeaveMonthlyBalanceService::class)->refreshEmployeeMonth($employee, $year, $month);
            }
        });
    }

    private function usableHalfUnit(float $balance): float
    {
        if ($balance < 0.5) {
            return 0.0;
        }

        return floor(($balance + 1e-9) * 2) / 2;
    }

    private function ledgerBalanceUpToMonth(
        LeaveAllocationM $allocation,
        LeaveBucket $bucket,
        int $year,
        int $month,
        string $monthEnd
    ): float {
        $sum = LeaveBalanceTransactionM::query()
            ->where('leave_allocation_id', $allocation->id)
            ->where('bucket', $bucket->value)
            ->where('period_year', $year)
            ->where(function ($q) use ($month, $monthEnd): void {
                $q->where(function ($sub) use ($month): void {
                    $sub->whereNotNull('period_month')->where('period_month', '<=', $month);
                })->orWhere(function ($sub) use ($monthEnd): void {
                    $sub->whereNull('period_month')->whereDate('effective_date', '<=', $monthEnd);
                });
            })
            ->sum('amount');

        return max(0.0, (float) $sum);
    }

    private function stampAdminOverrideMetadata(AttendanceM $attendance, string $reason, ?int $actorId): void
    {
        $attendance->refresh();
        $attendance->update([
            'attendance_source' => 'admin_override',
            'is_admin_unlocked' => true,
            'unlocked_by' => $actorId,
            'unlocked_at' => now(),
            'unlock_type' => 'hr_manual_override',
            'hr_approved_by' => $actorId,
            'hr_approved_at' => now(),
            'hr_approval_note' => $reason,
            'remarks' => $reason,
        ]);
    }
}
