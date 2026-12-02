<?php

namespace App\Http\Controllers\Web\HRMS\Attendance;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Web\HRMS\Concerns\HrmsCrudPage;
use App\Models\Core\UserM as User;
use App\Services\HRMS\Attendance\AttendanceViolationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AttendanceViolationC extends Controller
{
    use HrmsCrudPage;

    public function __construct(
        private AttendanceViolationService $violationService
    ) {}

    /**
     * Resolve employee display name SQL expression based on existing table columns.
     */
    private function getEmployeeNameSql(): string
    {
        $cols = [];
        if (Schema::hasColumn('employees_new', 'name')) {
            $cols[] = 'employees_new.name';
        }
        if (Schema::hasColumn('employees_new', 'full_name')) {
            $cols[] = 'employees_new.full_name';
        }
        if (Schema::hasColumn('employees_new', 'employee_name')) {
            $cols[] = 'employees_new.employee_name';
        }
        $cols[] = 'users.name';
        $cols[] = "'Employee'";

        return "COALESCE(" . implode(', ', $cols) . ")";
    }

    /**
     * Display Attendance Violations Audit Dashboard.
     */
    public function index(Request $request)
    {
        /** @var User|null $user */
        $user = Auth::user();
        $roleId = (int) ($user->system_role_id ?? $user->role_id ?? 0);
        $roleName = strtolower($user->role->name ?? '');
        $isSuperAdmin = (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) || $roleId === 1 || in_array($roleName, ['super_admin', 'super admin'], true);
        $isAdminOrHr = in_array($roleId, [2, 3], true) || in_array($roleName, ['admin', 'hr_admin', 'hr admin', 'hr', 'human resources'], true);
        
        $canViewAll = $isSuperAdmin || $isAdminOrHr || $this->userHasPermission('attendance.violations.view_all');
        $canViewTeam = ! $canViewAll && ($this->userHasPermission('attendance.violations.view_team') || $this->canViewTeam('attendance.violations.view_team'));
        $isEmployeeOnly = ! $canViewAll && ! $canViewTeam;

        $currentEmployee = $this->currentEmployee();
        $currentEmployeeId = $currentEmployee?->id;

        $now = Carbon::now(AttendanceViolationService::TIMEZONE);
        $currentYear = $now->format('Y');
        $currentMonth = $now->format('m');
        $currentMonthKey = $now->format('Y-m');

        $yearInput = $request->input('year');
        $monthInput = $request->input('month');
        $fromDate = $request->input('from_date') ?: $request->input('from');
        $toDate = $request->input('to_date') ?: $request->input('to');

        // Handle legacy combined "YYYY-MM" format in month input if passed
        if (!empty($monthInput) && str_contains($monthInput, '-')) {
            $parts = explode('-', $monthInput, 2);
            $yearInput = $parts[0];
            $monthInput = $parts[1];
        }

        if (empty($yearInput)) {
            $yearInput = $currentYear;
        }

        $isCustomRange = ($monthInput === 'custom' || (!empty($fromDate) || !empty($toDate)));

        if ($isCustomRange) {
            $monthInput = 'custom';
            $monthKey = 'custom';
        } else {
            if (empty($monthInput)) {
                $monthInput = $currentMonth;
            } else {
                $monthInput = str_pad((string) $monthInput, 2, '0', STR_PAD_LEFT);
            }
            $monthKey = sprintf('%04d-%02d', (int) $yearInput, (int) $monthInput);
        }

        // 1. Fetch Real-time Dashboard Summary Metrics with active filters and employee role scoping
        $summaryFilterParams = $request->all();
        $summaryFilterParams['year'] = $yearInput;
        $summaryFilterParams['month'] = $monthKey;
        $summaryFilterParams['from'] = $fromDate;
        $summaryFilterParams['to'] = $toDate;

        if ($isEmployeeOnly) {
            $summaryFilterParams['employee_id'] = $currentEmployeeId;
        } elseif ($canViewTeam) {
            $teamIds = $this->teamEmployeeIds(true);
            if ($request->filled('employee_id') && in_array((int) $request->input('employee_id'), $teamIds, true)) {
                $summaryFilterParams['employee_id'] = (int) $request->input('employee_id');
            } else {
                $summaryFilterParams['employee_ids'] = $teamIds;
            }
        } elseif ($request->filled('employee_id')) {
            $summaryFilterParams['employee_id'] = (int) $request->input('employee_id');
        }

        $summaryMetrics = $this->violationService->getSummaryMetrics($summaryFilterParams);

        // 2. Base Query with Dynamic Column Resolution
        $query = DB::table('attendance_violations')
            ->leftJoin('employees_new', 'employees_new.id', '=', 'attendance_violations.employee_id')
            ->leftJoin('users', 'users.id', '=', 'employees_new.user_id')
            ->leftJoin('attendances', 'attendances.id', '=', 'attendance_violations.attendance_id');

        if (Schema::hasColumn('attendance_violations', 'deleted_at')) {
            $query->whereNull('attendance_violations.deleted_at');
        }

        $empNameExpr = $this->getEmployeeNameSql();

        $selects = [
            'attendance_violations.*',
            DB::raw("{$empNameExpr} as employee_display_name"),
            'employees_new.employee_code',
            'attendances.attendance_status as current_attendance_status',
            'attendances.attendance_source',
        ];

        if (Schema::hasTable('departments') && Schema::hasColumn('employees_new', 'department_id')) {
            $query->leftJoin('departments', 'departments.id', '=', 'employees_new.department_id');
            $selects[] = 'departments.name as department_name';
        } else {
            $selects[] = DB::raw("NULL as department_name");
        }

        if (Schema::hasTable('designations') && Schema::hasColumn('employees_new', 'designation_id')) {
            $query->leftJoin('designations', 'designations.id', '=', 'employees_new.designation_id');
            $selects[] = 'designations.name as designation_name';
        } else {
            $selects[] = DB::raw("NULL as designation_name");
        }

        $query->addSelect($selects);

        // 3. Apply Multi-filters & Role Visibility Scope
        if ($isEmployeeOnly) {
            $query->where('attendance_violations.employee_id', $currentEmployeeId);
        } elseif ($canViewTeam) {
            $teamIds = $this->teamEmployeeIds(true);
            $query->whereIn('attendance_violations.employee_id', $teamIds);
            if ($request->filled('employee_id') && in_array((int) $request->input('employee_id'), $teamIds, true)) {
                $query->where('attendance_violations.employee_id', (int) $request->input('employee_id'));
            }
        } elseif ($request->filled('employee_id')) {
            $query->where('attendance_violations.employee_id', (int) $request->input('employee_id'));
        }

        if ($request->filled('type')) {
            $query->where('attendance_violations.type', $request->input('type'));
        }

        if (!$isCustomRange && !empty($monthKey) && $monthKey !== 'custom') {
            try {
                $monthDate = Carbon::parse($monthKey . '-01');
                $mStart = $monthDate->copy()->startOfMonth()->toDateString();
                $mEnd = $monthDate->copy()->endOfMonth()->toDateString();
                $query->whereDate('attendance_violations.violation_date', '>=', $mStart)
                      ->whereDate('attendance_violations.violation_date', '<=', $mEnd);
            } catch (\Throwable $e) {
                // Fallback ignore malformed month
            }
        } elseif ($isCustomRange) {
            if ($fromDate) {
                try {
                    $parsedFrom = Carbon::parse($fromDate)->toDateString();
                    $query->whereDate('attendance_violations.violation_date', '>=', $parsedFrom);
                } catch (\Throwable $e) {
                    $query->whereDate('attendance_violations.violation_date', '>=', $fromDate);
                }
            }
            if ($toDate) {
                try {
                    $parsedTo = Carbon::parse($toDate)->toDateString();
                    $query->whereDate('attendance_violations.violation_date', '<=', $parsedTo);
                } catch (\Throwable $e) {
                    $query->whereDate('attendance_violations.violation_date', '<=', $toDate);
                }
            }
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('users.name', 'like', "%{$search}%")
                  ->orWhere('users.email', 'like', "%{$search}%")
                  ->orWhere('employees_new.employee_code', 'like', "%{$search}%")
                  ->orWhere('attendance_violations.remarks', 'like', "%{$search}%");
            });
        }
        if ($request->filled('penalty_status')) {
            $status = $request->input('penalty_status');
            if ($status === 'regularized') {
                $query->where('attendances.attendance_source', 'regularization');
            } elseif ($status === 'converted_half_day') {
                $query->where('attendance_violations.converted_to_half_day', 1);
            } elseif ($status === 'converted_lwp') {
                $query->where('attendance_violations.converted_to_lwp', 1);
            } elseif ($status === 'consumed') {
                if (Schema::hasColumn('attendance_violations', 'is_consumed')) {
                    $query->where('attendance_violations.is_consumed', 1);
                }
            } elseif ($status === 'resolved') {
                $query->where('attendance_violations.policy_action', 'resolved');
            } elseif ($status === 'active') {
                if (Schema::hasColumn('attendance_violations', 'is_consumed')) {
                    $query->where(function ($q) {
                        $q->where('attendance_violations.is_consumed', 0)->orWhereNull('attendance_violations.is_consumed');
                    });
                }
                $query->where(function ($q) {
                    $q->whereNull('attendance_violations.policy_action')->orWhere('attendance_violations.policy_action', '!=', 'resolved');
                });
            }
        }

        $perPageInput = $request->input('per_page');
        if ($perPageInput === 'all' || $perPageInput == -1) {
            $perPage = 5000;
        } else {
            $perPage = (int) ($perPageInput ?: 25);
            if (!in_array($perPage, [10, 25, 50, 100, 250], true)) {
                $perPage = 25;
            }
        }

        $paginatedRows = $query->latest('attendance_violations.id')->paginate($perPage)->withQueryString();

        // 4. Enrich Row Items with Read-Only Audit Metrics
        $paginatedRows->getCollection()->transform(function ($row) {
            $row->human_type = $this->violationService->resolveHumanViolationLabel($row->type, $row->policy_action);
            $row->formatted_date = Carbon::parse($row->violation_date)->format('d M Y');
            $row->attendance_status_label = ucfirst(str_replace('_', ' ', $row->current_attendance_status ?? 'N/A'));

            return $row;
        });

        $this->violationService->enrichViolationsWithCycles($paginatedRows->getCollection());

        // 5. Dropdown Options for Filters
        $departments = Schema::hasTable('departments') ? (Schema::hasColumn('departments', 'deleted_at') ? DB::table('departments')->whereNull('deleted_at')->pluck('name', 'id')->toArray() : DB::table('departments')->pluck('name', 'id')->toArray()) : [];
        $designations = Schema::hasTable('designations') ? (Schema::hasColumn('designations', 'deleted_at') ? DB::table('designations')->whereNull('deleted_at')->pluck('name', 'id')->toArray() : DB::table('designations')->pluck('name', 'id')->toArray()) : [];
        $types = [
            'late_login' => 'Late Login Warning',
            'early_logout' => 'Early Logout Warning',
            'missed_punch' => 'Missed Punch Warning',
        ];
        $penaltyStatuses = [
            'active' => 'Active',
            'consumed' => 'Consumed',
            'converted_half_day' => 'Converted to Half Day',
            'converted_lwp' => 'Converted to LWP',
            'regularized' => 'Regularized',
            'resolved' => 'Resolved',
        ];

        // Year and Month options (real DB years + current year)
        $dbYearsQuery = DB::table('attendance_violations')->whereNotNull('violation_date');
        if (Schema::hasColumn('attendance_violations', 'deleted_at')) {
            $dbYearsQuery->whereNull('deleted_at');
        }
        $dbYears = $dbYearsQuery
            ->selectRaw('DISTINCT YEAR(violation_date) as yr')
            ->orderByDesc('yr')
            ->pluck('yr')
            ->map(fn ($y) => (string) $y)
            ->filter()
            ->values()
            ->all();
        if (!in_array((string) $currentYear, $dbYears, true)) {
            array_unshift($dbYears, (string) $currentYear);
        }
        rsort($dbYears);
        $years = [];
        foreach ($dbYears as $y) {
            $years[$y] = $y;
        }
        $months = get_filter_months(true);

        $employeeOptions = [];
        $today = Carbon::now(AttendanceViolationService::TIMEZONE)->toDateString();
        $teamIds = [];

        if ($canViewAll) {
            $empQuery = DB::table('employees_new')
                ->leftJoin('users', 'users.id', '=', 'employees_new.user_id')
                ->join('employee_profiles', 'employee_profiles.employee_id', '=', 'employees_new.id')
                ->where('employee_profiles.profile_status', 'approved')
                ->where(function ($q) {
                    $q->whereNull('employees_new.is_active')->orWhere('employees_new.is_active', 1);
                })
                ->where(function ($q) {
                    $q->whereNull('employees_new.employment_status')
                      ->orWhereNotIn('employees_new.employment_status', ['terminated', 'exit', 'resigned', 'relieved', 'inactive']);
                })
                ->where(function ($q) use ($today) {
                    $q->whereNull('employees_new.relieving_date')->orWhere('employees_new.relieving_date', '>', $today);
                })
                ->select('employees_new.id', DB::raw("{$empNameExpr} as name"), 'employees_new.employee_code');

            if (Schema::hasColumn('employees_new', 'deleted_at')) {
                $empQuery->whereNull('employees_new.deleted_at');
            }

            $employeeOptions = $empQuery->orderBy('name')->get()->mapWithKeys(function ($e) {
                return [$e->id => "{$e->name} ({$e->employee_code})"];
            })->toArray();
        } elseif ($canViewTeam) {
            $teamIds = $this->teamEmployeeIds(true);
            $empQuery = DB::table('employees_new')
                ->leftJoin('users', 'users.id', '=', 'employees_new.user_id')
                ->whereIn('employees_new.id', !empty($teamIds) ? $teamIds : [-1])
                ->where(function ($q) {
                    $q->whereNull('employees_new.is_active')->orWhere('employees_new.is_active', 1);
                })
                ->where(function ($q) {
                    $q->whereNull('employees_new.employment_status')
                      ->orWhereNotIn('employees_new.employment_status', ['terminated', 'exit', 'resigned', 'relieved', 'inactive']);
                })
                ->where(function ($q) use ($today) {
                    $q->whereNull('employees_new.relieving_date')->orWhere('employees_new.relieving_date', '>', $today);
                })
                ->select('employees_new.id', DB::raw("{$empNameExpr} as name"), 'employees_new.employee_code');

            $employeeOptions = $empQuery->orderBy('name')->get()->mapWithKeys(function ($e) {
                return [$e->id => "{$e->name} ({$e->employee_code})"];
            })->toArray();
        }

        // Include exited employees in filter only if they have violations in the selected period
        if ($canViewAll || $canViewTeam) {
            $exitedQuery = DB::table('attendance_violations as av')
                ->join('employees_new', 'employees_new.id', '=', 'av.employee_id')
                ->leftJoin('users', 'users.id', '=', 'employees_new.user_id')
                ->where(function ($q) use ($today) {
                    $q->where('employees_new.is_active', 0)
                      ->orWhereIn('employees_new.employment_status', ['terminated', 'exit', 'resigned', 'relieved', 'inactive'])
                      ->orWhere(function ($rq) use ($today) {
                          $rq->whereNotNull('employees_new.relieving_date')
                             ->where('employees_new.relieving_date', '<=', $today);
                      });
                });

            if (Schema::hasColumn('attendance_violations', 'deleted_at')) {
                $exitedQuery->whereNull('av.deleted_at');
            }

            if (!$canViewAll && $canViewTeam) {
                $exitedQuery->whereIn('av.employee_id', !empty($teamIds) ? $teamIds : [-1]);
            }

            if (!$isCustomRange && isset($mStart, $mEnd)) {
                $exitedQuery->whereBetween('av.violation_date', [$mStart, $mEnd]);
            } elseif ($isCustomRange) {
                if (!empty($parsedFrom)) {
                    $exitedQuery->whereDate('av.violation_date', '>=', $parsedFrom);
                }
                if (!empty($parsedTo)) {
                    $exitedQuery->whereDate('av.violation_date', '<=', $parsedTo);
                }
            }

            $exitedEmployees = $exitedQuery
                ->select('employees_new.id', DB::raw("{$empNameExpr} as name"), 'employees_new.employee_code')
                ->distinct()
                ->orderBy('name')
                ->get();

            foreach ($exitedEmployees as $e) {
                if (!isset($employeeOptions[$e->id])) {
                    $employeeOptions[$e->id] = "{$e->name} ({$e->employee_code}) [Exited]";
                }
            }
        }

        return view('hrms.attendance.violations.index', [
            'accesses' => $this->accesses(),
            'active' => 'attendance',
            'summaryMetrics' => $summaryMetrics,
            'rows' => $paginatedRows,
            'canViewAll' => $canViewAll,
            'canViewTeam' => $canViewTeam,
            'isEmployeeOnly' => $isEmployeeOnly,
            'filters' => [
                'types' => $types,
                'penalty_statuses' => $penaltyStatuses,
                'years' => $years,
                'months' => $months,
                'employee_options' => $employeeOptions,
                'selected_year' => $yearInput,
                'selected_month' => $monthInput,
                'current_year' => $currentYear,
                'current_month' => $currentMonth,
            ],
            'pageTitle' => $isEmployeeOnly ? 'My Attendance Violations' : 'Attendance Violations Audit Dashboard',
            'pageSubtitle' => $isEmployeeOnly ? 'Your personal attendance discipline, missed punch cycles, and penalty conversions.' : 'Enterprise audit overview of attendance discipline, missed punch cycles, and penalty conversions.',
        ]);
    }

    /**
     * AJAX Payload for Employee Audit Side Drawer.
     */
    public function employeeAudit(Request $request, int $employeeId)
    {
        /** @var User|null $user */
        $user = Auth::user();
        $roleId = (int) ($user->system_role_id ?? $user->role_id ?? 0);
        $roleName = strtolower($user->role->name ?? '');
        $isSuperAdmin = (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) || $roleId === 1 || in_array($roleName, ['super_admin', 'super admin'], true);
        $isAdminOrHr = in_array($roleId, [2, 3], true) || in_array($roleName, ['admin', 'hr_admin', 'hr admin', 'hr', 'human resources'], true);
        
        $canViewAll = $isSuperAdmin || $isAdminOrHr || $this->userHasPermission('attendance.violations.view_all');
        $canViewTeam = ! $canViewAll && ($this->userHasPermission('attendance.violations.view_team') || $this->canViewTeam('attendance.violations.view_team'));

        $currentEmployee = $this->currentEmployee();
        $currentEmployeeId = $currentEmployee?->id;

        if (! $canViewAll) {
            if ($canViewTeam) {
                $teamIds = $this->teamEmployeeIds(true);
                abort_if(! in_array($employeeId, $teamIds, true), 403, 'Unauthorized access to employee audit.');
            } else {
                abort_if((int) $employeeId !== (int) $currentEmployeeId, 403, 'Unauthorized access to employee audit.');
            }
        }

        $month = $request->input('month');
        $year = $request->input('year');
        $fromDate = $request->input('from_date') ?: $request->input('from');
        $toDate = $request->input('to_date') ?: $request->input('to');

        if ($month && $month !== 'custom' && !str_contains($month, '-') && $year) {
            $month = sprintf('%04d-%02d', (int) $year, (int) $month);
        }

        if (empty($month) && empty($fromDate) && empty($toDate)) {
            $month = Carbon::now(AttendanceViolationService::TIMEZONE)->format('Y-m');
        }

        $payload = $this->violationService->getEmployeeAuditPayload($employeeId, $month, $fromDate, $toDate);
        return response()->json($payload);
    }

    /**
     * AJAX Payload for Attendance Detail Audit Modal.
     */
    public function attendanceAudit(int $attendanceId)
    {
        /** @var User|null $user */
        $user = Auth::user();
        $roleId = (int) ($user->system_role_id ?? $user->role_id ?? 0);
        $roleName = strtolower($user->role->name ?? '');
        $isSuperAdmin = (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) || $roleId === 1 || in_array($roleName, ['super_admin', 'super admin'], true);
        $isAdminOrHr = in_array($roleId, [2, 3], true) || in_array($roleName, ['admin', 'hr_admin', 'hr admin', 'hr', 'human resources'], true);
        $canViewAll = $isSuperAdmin || $isAdminOrHr || $this->userHasPermission('attendance.violations.view_all');
        $canViewTeam = ! $canViewAll && ($this->userHasPermission('attendance.violations.view_team') || $this->canViewTeam('attendance.violations.view_team'));

        $currentEmployee = $this->currentEmployee();
        $currentEmployeeId = $currentEmployee?->id;

        if (! $canViewAll) {
            $att = DB::table('attendances')->where('id', $attendanceId)->first();
            if ($att) {
                if ($canViewTeam) {
                    $teamIds = $this->teamEmployeeIds(true);
                    abort_if(! in_array($att->employee_id, $teamIds, true), 403, 'Unauthorized access.');
                } else {
                    abort_if((int) $att->employee_id !== (int) $currentEmployeeId, 403, 'Unauthorized access.');
                }
            }
        }

        $payload = $this->violationService->getAttendanceAuditDetail($attendanceId);
        return response()->json($payload);
    }

    /**
     * CSV/Excel Audit Log Export.
     */
    public function exportExcel(Request $request)
    {
        $query = DB::table('attendance_violations')
            ->leftJoin('employees_new', 'employees_new.id', '=', 'attendance_violations.employee_id')
            ->leftJoin('users', 'users.id', '=', 'employees_new.user_id')
            ->leftJoin('attendances', 'attendances.id', '=', 'attendance_violations.attendance_id');

        if (Schema::hasColumn('attendance_violations', 'deleted_at')) {
            $query->whereNull('attendance_violations.deleted_at');
        }

        if ($request->filled('employee_id')) {
            $query->where('attendance_violations.employee_id', $request->input('employee_id'));
        }
        if ($request->filled('department_id') && Schema::hasColumn('employees_new', 'department_id')) {
            $query->where('employees_new.department_id', $request->input('department_id'));
        }
        if ($request->filled('designation_id') && Schema::hasColumn('employees_new', 'designation_id')) {
            $query->where('employees_new.designation_id', $request->input('designation_id'));
        }
        if ($request->filled('type')) {
            $query->where('attendance_violations.type', $request->input('type'));
        }
        $exportMonth = $request->input('month');
        $exportYear = $request->input('year');
        if ($exportMonth && $exportMonth !== 'custom') {
            if (!str_contains($exportMonth, '-') && $exportYear) {
                $exportMonth = sprintf('%04d-%02d', (int) $exportYear, (int) $exportMonth);
            }
            try {
                $monthDate = Carbon::parse($exportMonth . '-01');
                $query->whereDate('attendance_violations.violation_date', '>=', $monthDate->copy()->startOfMonth()->toDateString())
                      ->whereDate('attendance_violations.violation_date', '<=', $monthDate->copy()->endOfMonth()->toDateString());
            } catch (\Throwable $e) {}
        } else {
            if ($request->filled('from')) {
                $query->whereDate('attendance_violations.violation_date', '>=', $request->input('from'));
            }
            if ($request->filled('to')) {
                $query->whereDate('attendance_violations.violation_date', '<=', $request->input('to'));
            }
        }

        $empNameExpr = $this->getEmployeeNameSql();

        $selects = [
            'attendance_violations.violation_date',
            'attendance_violations.type',
            'attendance_violations.minutes',
            'attendance_violations.remarks',
            'attendance_violations.policy_action',
            'attendance_violations.converted_to_half_day',
            'attendance_violations.converted_to_lwp',
            'attendance_violations.is_consumed',
            'attendance_violations.created_at',
            DB::raw("{$empNameExpr} as employee_name"),
            'employees_new.employee_code',
            'attendances.attendance_status',
        ];

        if (Schema::hasTable('departments') && Schema::hasColumn('employees_new', 'department_id')) {
            $query->leftJoin('departments', 'departments.id', '=', 'employees_new.department_id');
            $selects[] = 'departments.name as department_name';
        }

        if (Schema::hasTable('designations') && Schema::hasColumn('employees_new', 'designation_id')) {
            $query->leftJoin('designations', 'designations.id', '=', 'employees_new.designation_id');
            $selects[] = 'designations.name as designation_name';
        }

        $records = $query->select($selects)->latest('attendance_violations.id')->get();
        $this->violationService->enrichViolationsWithCycles($records);

        $filename = 'attendance_violations_audit_' . Carbon::now()->format('Y_m_d_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($records) {
            $file = fopen('php://output', 'w');
            fputcsv($file, [
                'S.No.',
                'Employee Name',
                'Employee Code',
                'Department',
                'Designation',
                'Violation Date',
                'Violation Type',
                'Minutes',
                'Active Counter',
                'Penalty Status',
                'Attendance Status',
                'Remarks',
                'Created At',
            ]);

            foreach ($records as $index => $row) {
                $humanType = $this->violationService->resolveHumanViolationLabel($row->type, $row->policy_action);

                fputcsv($file, [
                    $index + 1,
                    $row->employee_name,
                    $row->employee_code,
                    $row->department_name ?? 'N/A',
                    $row->designation_name ?? 'N/A',
                    Carbon::parse($row->violation_date)->format('d M Y'),
                    $humanType,
                    $row->minutes ?? 0,
                    $row->active_counter ?? '-',
                    $row->penalty_status_label ?? 'Active',
                    ucfirst(str_replace('_', ' ', $row->attendance_status ?? 'N/A')),
                    $row->remarks ?? '',
                    Carbon::parse($row->created_at)->format('d M Y h:i A'),
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
