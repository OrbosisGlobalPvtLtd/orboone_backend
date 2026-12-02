<?php

namespace App\Services\HRMS\Terms;

use App\Models\HRMS\Employee\EmployeeM;
use App\Models\HRMS\Terms\CompanyTermsM;
use App\Models\HRMS\Terms\EmployeeTermsAcceptanceM;
use Illuminate\Support\Facades\DB;

class EmployeeTermsS
{
    private const ADMIN_ROLES = [
        'super_admin', 'admin', 'hr_admin', 'finance_admin',
        'project_admin', 'operations_admin', 'custom_admin',
    ];

    public function policyTypeForEmployee(?EmployeeM $employee): string
    {
        if (! $employee) {
            return 'full_time';
        }

        if ($employee->employee_stage === 'internship' || $employee->employment_type === 'intern') {
            return 'intern';
        }

        return 'full_time';
    }

    public function currentPublished(?string $policyType = null): ?CompanyTermsM
    {
        try {
            $query = CompanyTermsM::query()
                ->where('status', 'published')
                ->where(function ($q) {
                    $q->whereNull('effective_at')->orWhere('effective_at', '<=', now());
                });

            if ($policyType) {
                $query->where('policy_type', $policyType);
            }

            return $query->orderByDesc('effective_at')
                ->orderByDesc('id')
                ->first();
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function currentPublishedForUser(mixed $user, ?string $overrideType = null): ?CompanyTermsM
    {
        if ($overrideType && in_array($overrideType, ['full_time', 'intern'])) {
            return $this->currentPublished($overrideType) ?: $this->currentPublished();
        }

        $employee = $this->employeeForUser($user);
        $type = $this->policyTypeForEmployee($employee);

        return $this->currentPublished($type) ?: $this->currentPublished();
    }

    public function employeeForUser(mixed $user): ?EmployeeM
    {
        if (! $user || ! method_exists($user, 'employee')) {
            return null;
        }

        if (method_exists($user, 'hasRole') && $user->hasRole(self::ADMIN_ROLES)) {
            return null;
        }

        if ($user->relationLoaded('employee') && $user->employee) {
            return $user->employee;
        }

        return EmployeeM::query()->where('user_id', $user->id)->first();
    }

    public function hasAccepted(mixed $user, ?CompanyTermsM $terms = null): bool
    {
        $terms = $terms ?: $this->currentPublishedForUser($user);
        $employee = $this->employeeForUser($user);

        if (! $terms || ! $employee) {
            return true;
        }

        try {
            return EmployeeTermsAcceptanceM::query()
                ->where('employee_id', $employee->id)
                ->where('terms_id', $terms->id)
                ->exists();
        } catch (\Throwable $e) {
            return true;
        }
    }

    public function accept(mixed $user, CompanyTermsM $terms, string $channel, ?string $ip, ?string $userAgent): bool
    {
        $employee = $this->employeeForUser($user);
        if (! $employee) {
            return false;
        }

        return DB::transaction(function () use ($employee, $terms, $channel, $ip, $userAgent) {
            EmployeeTermsAcceptanceM::query()->firstOrCreate(
                ['employee_id' => $employee->id, 'terms_id' => $terms->id],
                [
                    'accepted_at' => now(),
                    'accepted_via' => $channel,
                    'ip_address' => $ip,
                    'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
                ]
            );

            return true;
        });
    }

    public function acceptanceRequired(mixed $user): bool
    {
        $terms = $this->currentPublishedForUser($user);
        return $terms !== null && $this->employeeForUser($user) !== null && ! $this->hasAccepted($user, $terms);
    }
}
