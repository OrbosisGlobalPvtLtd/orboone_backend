<?php

namespace App\Services\HRMS\Employee;

use Illuminate\Support\Facades\DB;

class EmployeeS
{
    public function generateEmployeeCode(
        string $table = 'employees_new',
        string $prefix = 'OG-EMP-',
        bool $lockForUpdate = false
    ): string {
        $driver = DB::getDriverName();
        $lockName = 'hrms_emp_code_' . $table;
        $lockAcquired = false;

        if ($lockForUpdate && $driver === 'mysql') {
            $res = DB::selectOne('SELECT GET_LOCK(?, 5) AS acquired', [$lockName]);
            $lockAcquired = (int) ($res->acquired ?? 0) === 1;
        }

        try {
            if ($driver === 'mysql') {
                $firstCode = $prefix . '001';
                $hasFirst = DB::table($table)
                    ->where('employee_code', $firstCode)
                    ->exists();

                if (! $hasFirst) {
                    return $firstCode;
                }

                $prefixLen = strlen($prefix);
                $regex = '^' . preg_quote($prefix, '/') . '[0-9]+$';

                $row = DB::selectOne(
                    "SELECT MIN(n.num + 1) AS next_num
                     FROM (
                         SELECT CAST(SUBSTRING(employee_code, ?) AS UNSIGNED) AS num
                         FROM `{$table}`
                         WHERE employee_code REGEXP ?
                     ) n
                     WHERE n.num >= 1
                       AND NOT EXISTS (
                           SELECT 1
                           FROM `{$table}` e2
                           WHERE CAST(e2.employee_code AS BINARY) = CAST(CONCAT(
                               ?,
                               IF(n.num + 1 < 1000, LPAD(n.num + 1, 3, '0'), CAST(n.num + 1 AS CHAR))
                           ) AS BINARY)
                       )",
                    [$prefixLen + 1, $regex, $prefix]
                );

                $next = max(1, (int) ($row->next_num ?? 1));

                return $prefix . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
            }

            // Fallback for SQLite / other drivers (e.g. test suites)
            $codes = DB::table($table)
                ->where('employee_code', 'like', $prefix . '%')
                ->pluck('employee_code');

            $used = [];
            $pattern = '/^' . preg_quote($prefix, '/') . '(\d+)$/';
            foreach ($codes as $code) {
                if (preg_match($pattern, (string) $code, $m)) {
                    $used[(int) $m[1]] = true;
                }
            }

            $next = 1;
            while (isset($used[$next])) {
                $next++;
            }

            return $prefix . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
        } finally {
            if ($lockAcquired) {
                DB::selectOne('SELECT RELEASE_LOCK(?)', [$lockName]);
            }
        }
    }

    public function createFormData(?int $includeManagerId = null): array
    {
        $departments = DB::table('departments')
            ->orderBy('name')
            ->get();

        $designations = DB::table('designations')
            ->where('is_active', 1)
            ->orderBy('name')
            ->get();

        $reportingManagers = DB::table('employees_new')
            ->join('users', 'users.id', '=', 'employees_new.user_id')
            ->leftJoin('employee_profiles', 'employee_profiles.employee_id', '=', 'employees_new.id')
            ->where('employees_new.is_active', 1)
            ->where(function ($query) use ($includeManagerId) {
                $query->where(function ($q) {
                    $q->where('employee_profiles.is_profile_completed', 1)
                        ->where('employee_profiles.profile_status', 'approved');
                });
                if ($includeManagerId) {
                    $query->orWhere('employees_new.id', $includeManagerId);
                }
            })
            ->select('employees_new.id', 'employees_new.employee_code', 'users.name')
            ->orderBy('users.name')
            ->get();

        $roles = DB::table('roles')
            ->where('status', 1)
            ->orderBy('id')
            ->get();

        $attendanceTimes = DB::table('attendance_times')
            ->where('is_active', 1)
            ->orderBy('id')
            ->get();

        return [
            'departments' => $departments,
            'designations' => $designations,
            'reportingManagers' => $reportingManagers,
            'roles' => $roles,
            'attendanceTimes' => $attendanceTimes,
        ];
    }
}
