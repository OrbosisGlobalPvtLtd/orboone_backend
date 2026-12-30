<?php

namespace App\Http\Controllers\Web\HRMS\Employee;

use App\Http\Controllers\Controller;
use App\Mail\EmployeeCredentialMail;
use App\Models\Core\UserM;
use App\Models\HRMS\Employee\EmployeeM;
use App\Models\HRMS\Leave\LeaveAllocationM;
use App\Services\HRMS\Employee\EmployeeProfileS;
use App\Services\HRMS\Notification\NotificationS;
use App\Services\HRMS\Employee\EmployeeFileS;
use App\Services\HRMS\Employee\EmployeeExitProcessS;
use App\Services\HRMS\Employee\EmployeeLifecycleService;
use App\Services\HRMS\Employee\EmployeePermanentDeleteS;
use App\Services\HRMS\Employee\EmployeeSalaryHistoryService;
use App\Services\HRMS\Employee\EmployeeS;
use App\Services\HRMS\Employee\EmployeeShiftAssignmentService;
use App\Services\HRMS\Leave\LeaveAllocationService;
use App\Services\HRMS\Reporting\ReportingScopeS;
use App\Http\Requests\Web\HRMS\Employee\InitiateExitRequest;
use App\Http\Requests\Web\HRMS\Employee\StoreEmployeeOnboardingRequest;
use App\Http\Requests\Web\HRMS\Employee\UpdateManageEmployeeRequest;
use Carbon\Carbon;
use RuntimeException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log as FacadesLog;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EmployeeC extends Controller
{
    private string $employeeTable = 'employees_new';
    private string $profileTable = 'employee_profiles';

    private EmployeeS $employeeService;
    private EmployeeLifecycleService $lifecycleService;
    private EmployeeSalaryHistoryService $salaryHistoryService;
    private EmployeePermanentDeleteS $permanentDeleteService;
    private EmployeeExitProcessS $exitProcessService;
    private EmployeeShiftAssignmentService $shiftAssignmentService;
    private LeaveAllocationService $leaveAllocationService;

    public function __construct(
        EmployeeS $employeeService,
        EmployeeLifecycleService $lifecycleService,
        EmployeeSalaryHistoryService $salaryHistoryService,
        EmployeePermanentDeleteS $permanentDeleteService,
        EmployeeExitProcessS $exitProcessService,
        EmployeeShiftAssignmentService $shiftAssignmentService,
        LeaveAllocationService $leaveAllocationService,
    ) {
        $this->employeeService = $employeeService;
        $this->lifecycleService = $lifecycleService;
        $this->salaryHistoryService = $salaryHistoryService;
        $this->permanentDeleteService = $permanentDeleteService;
        $this->exitProcessService = $exitProcessService;
        $this->shiftAssignmentService = $shiftAssignmentService;
        $this->leaveAllocationService = $leaveAllocationService;
    }

    public function index(Request $request)
    {
        $employeeTable = $this->employeeTable;
        $profileTable = $this->profileTable;

        $userPhoneSelect = Schema::hasColumn('users', 'phone')
            ? 'users.phone'
            : DB::raw('NULL as phone');

        $hasAttendanceTime = Schema::hasTable('attendance_times')
            && Schema::hasColumn($employeeTable, 'attendance_time_id');

        $documentStats = null;

        if (Schema::hasTable('employee_documents_new')) {
            $documentStats = DB::table('employee_documents_new')
                ->select(
                    'employee_id',
                    DB::raw('COUNT(*) as uploaded_documents_count'),
                    DB::raw("SUM(CASE WHEN verification_status = 'verified' THEN 1 ELSE 0 END) as verified_documents_count"),
                    DB::raw("SUM(CASE WHEN verification_status = 'pending' THEN 1 ELSE 0 END) as pending_documents_count"),
                    DB::raw("SUM(CASE WHEN verification_status = 'rejected' THEN 1 ELSE 0 END) as rejected_documents_count")
                )
                ->groupBy('employee_id');
        }

        $today = Carbon::now('Asia/Kolkata')->toDateString();

        $latestShiftSub = DB::table('employee_shift_timings')
            ->where('is_active', 1)
            ->where(function ($q) use ($today) {
                $q->whereNull('effective_from')
                    ->orWhereDate('effective_from', '<=', $today);
            })
            ->where(function ($q) use ($today) {
                $q->whereNull('effective_to')
                    ->orWhereDate('effective_to', '>=', $today);
            })
            ->select('employee_id', DB::raw('MAX(id) as max_id'))
            ->groupBy('employee_id');

        $activeShiftTimingSub = DB::table('employee_shift_timings')
            ->joinSub($latestShiftSub, 'latest_shift', function ($join) {
                $join->on('employee_shift_timings.id', '=', 'latest_shift.max_id');
            })
            ->leftJoin('attendance_times', 'attendance_times.id', '=', 'employee_shift_timings.attendance_time_id')
            ->select(
                'employee_shift_timings.employee_id',
                'attendance_times.name as timing_shift_name',
                'attendance_times.shift_type as timing_shift_type'
            );

        $latestPolicySub = DB::table('employee_policy_assignments')
            ->where('policy_type', 'attendance')
            ->where('is_active', 1)
            ->where(function ($q) use ($today) {
                $q->whereNull('effective_from')
                    ->orWhereDate('effective_from', '<=', $today);
            })
            ->where(function ($q) use ($today) {
                $q->whereNull('effective_to')
                    ->orWhereDate('effective_to', '>=', $today);
            })
            ->select('employee_id', DB::raw('MAX(id) as max_id'))
            ->groupBy('employee_id');

        $activeAssignmentsSub = DB::table('employee_policy_assignments')
            ->joinSub($latestPolicySub, 'latest_policy', function ($join) {
                $join->on('employee_policy_assignments.id', '=', 'latest_policy.max_id');
            })
            ->join('attendance_policy_rules', 'attendance_policy_rules.id', '=', 'employee_policy_assignments.policy_id')
            ->select('employee_policy_assignments.employee_id', 'attendance_policy_rules.policy_name');

        $baseQuery = DB::table($employeeTable)
            ->join('users', 'users.id', '=', $employeeTable . '.user_id')
            ->leftJoinSub($activeShiftTimingSub, 'active_shift_timing', function ($join) use ($employeeTable) {
                $join->on('active_shift_timing.employee_id', '=', $employeeTable . '.id');
            })
            ->leftJoinSub($activeAssignmentsSub, 'active_attendance_policy', function ($join) use ($employeeTable) {
                $join->on('active_attendance_policy.employee_id', '=', $employeeTable . '.id');
            })
            ->leftJoin('departments', 'departments.id', '=', $employeeTable . '.department_id')
            ->leftJoin('designations', 'designations.id', '=', $employeeTable . '.designation_id')
            ->leftJoin($employeeTable . ' as manager', 'manager.id', '=', $employeeTable . '.reporting_manager_employee_id')
            ->leftJoin('users as manager_user', 'manager_user.id', '=', 'manager.user_id')
            ->leftJoin($profileTable, $profileTable . '.employee_id', '=', $employeeTable . '.id');

        if ($hasAttendanceTime) {
            $baseQuery->leftJoin('attendance_times', 'attendance_times.id', '=', $employeeTable . '.attendance_time_id');
        }

        if ($documentStats) {
            $baseQuery->leftJoinSub($documentStats, 'doc_stats', function ($join) use ($employeeTable) {
                $join->on('doc_stats.employee_id', '=', $employeeTable . '.id');
            });
        }

        $baseQuery
            ->where($profileTable . '.is_profile_completed', 1)
            ->where($profileTable . '.profile_status', 'approved');

        if (Schema::hasColumn($employeeTable, 'employment_status')) {
            $baseQuery->whereNotIn(DB::raw("LOWER(TRIM(COALESCE({$employeeTable}.employment_status, '')))"), ['exited', 'terminated', 'absconded']);
        }

        if (Schema::hasTable('employee_exit_processes')) {
            $baseQuery->whereNotExists(function ($sub) use ($employeeTable) {
                $sub->select(DB::raw(1))
                    ->from('employee_exit_processes')
                    ->whereColumn('employee_exit_processes.employee_id', $employeeTable . '.id')
                    ->where(function ($eq) {
                        $eq->where('employee_exit_processes.status', 'exit_completed')
                            ->orWhere('employee_exit_processes.final_status', 'completed');
                    });
            });
        }

        $baseQuery->select(
            $employeeTable . '.*',
            'users.name',
            'users.email',
            $userPhoneSelect,
            'departments.name as department_name',
            'designations.name as designation_name',
            'manager_user.name as manager_name',
            'manager.employee_code as manager_code',
            $profileTable . '.profile_image',
            $profileTable . '.profile_status',
            $profileTable . '.is_profile_completed',
            DB::raw("CASE 
                WHEN active_shift_timing.timing_shift_type = 'dynamic_hours' THEN 'Dynamic Hours'
                WHEN active_shift_timing.timing_shift_type = 'flexible_part_time' THEN 'Flexible Part Time'
                WHEN active_shift_timing.timing_shift_name IS NOT NULL THEN active_shift_timing.timing_shift_name
                WHEN active_attendance_policy.policy_name = 'Flexible Part Time Policy' THEN 'Flexible Part Time'
                WHEN active_attendance_policy.policy_name = 'Default Attendance Policy' THEN 'General Shift'
                WHEN active_attendance_policy.policy_name = 'General Shift Policy' THEN 'General Shift'
                WHEN active_attendance_policy.policy_name = 'Part Time Attendance Policy' THEN 'Part Time Shift'
                WHEN active_attendance_policy.policy_name = 'Half Day Attendance Policy' THEN 'Half Day Shift'
                WHEN active_attendance_policy.policy_name = 'WFH Attendance Policy' THEN 'WFH Shift'
                WHEN active_attendance_policy.policy_name = 'Half Day Morning Policy' THEN 'Half Day Morning Shift'
                WHEN active_attendance_policy.policy_name = 'Half Day Evening Policy' THEN 'Half Day Evening Shift'
                WHEN active_attendance_policy.policy_name IS NOT NULL THEN TRIM(REPLACE(active_attendance_policy.policy_name, 'Policy', ''))
                " . ($hasAttendanceTime ? "WHEN attendance_times.name IS NOT NULL THEN attendance_times.name" : "") . "
                ELSE 'General Shift'
            END as shift_name"),
            DB::raw($documentStats ? 'COALESCE(doc_stats.uploaded_documents_count, 0) as uploaded_documents_count' : '0 as uploaded_documents_count'),
            DB::raw($documentStats ? 'COALESCE(doc_stats.verified_documents_count, 0) as verified_documents_count' : '0 as verified_documents_count'),
            DB::raw($documentStats ? 'COALESCE(doc_stats.pending_documents_count, 0) as pending_documents_count' : '0 as pending_documents_count'),
            DB::raw($documentStats ? 'COALESCE(doc_stats.rejected_documents_count, 0) as rejected_documents_count' : '0 as rejected_documents_count')
        );

        if ($request->has('ajax_table')) {
            try {
                $query = clone $baseQuery;

                if ($request->filled('department')) {
                    $query->where($employeeTable . '.department_id', $request->department);
                }

                if ($request->filled('work_mode')) {
                    $query->where($employeeTable . '.work_mode', $request->work_mode);
                }

                if ($request->filled('employment_type')) {
                    $query->where($employeeTable . '.employment_type', $request->employment_type);
                }

                $statusParam = $request->input('status');
                $status = strtolower(trim((string) $statusParam));

                if ($status === 'active') {
                    $query->where($employeeTable . '.employment_status', 'active');
                    if (Schema::hasColumn($employeeTable, 'is_active')) {
                        $query->where($employeeTable . '.is_active', 1);
                    }
                } elseif ($status === 'inactive') {
                    $query->where(function ($q) use ($employeeTable) {
                        $q->where($employeeTable . '.employment_status', 'inactive');
                        if (Schema::hasColumn($employeeTable, 'is_active')) {
                            $q->orWhere($employeeTable . '.is_active', 0);
                        }
                    });
                } elseif (in_array($status, ['probation', 'internship', 'permanent'], true)) {
                    $query->where($employeeTable . '.employment_status', 'active')
                        ->where($employeeTable . '.employee_stage', $status);
                    if (Schema::hasColumn($employeeTable, 'is_active')) {
                        $query->where($employeeTable . '.is_active', 1);
                    }
                } elseif ($status === 'notice' || $status === 'notice_period') {
                    $query->where(function ($q) use ($employeeTable) {
                        $q->where($employeeTable . '.employment_status', 'notice_period');
                        if (Schema::hasColumn($employeeTable, 'notice_status')) {
                            $q->orWhere($employeeTable . '.notice_status', 'active');
                        } else {
                            $q->orWhereNotNull($employeeTable . '.relieving_date');
                        }
                    });
                    if (Schema::hasColumn($employeeTable, 'is_active')) {
                        $query->where($employeeTable . '.is_active', 1);
                    }
                } elseif ($status !== '' && $status !== 'all') {
                    $query->where($employeeTable . '.employment_status', $status);
                } elseif (! $request->has('status')) {
                    // Default to active employees when status filter parameter is omitted
                    $query->where($employeeTable . '.employment_status', 'active');
                    if (Schema::hasColumn($employeeTable, 'is_active')) {
                        $query->where($employeeTable . '.is_active', 1);
                    }
                }

                $totalQuery = clone $baseQuery;
                $recordsTotal = $totalQuery->count();

                $searchValue = $request->input('search.value');

                if (! empty($searchValue)) {
                    $query->where(function ($q) use ($searchValue, $employeeTable) {
                        $q->where('users.name', 'like', "%{$searchValue}%")
                            ->orWhere('users.email', 'like', "%{$searchValue}%")
                            ->orWhere($employeeTable . '.employee_code', 'like', "%{$searchValue}%")
                            ->orWhere('departments.name', 'like', "%{$searchValue}%")
                            ->orWhere('designations.name', 'like', "%{$searchValue}%")
                            ->orWhere($employeeTable . '.employment_type', 'like', "%{$searchValue}%")
                            ->orWhere($employeeTable . '.employee_stage', 'like', "%{$searchValue}%")
                            ->orWhere($employeeTable . '.work_mode', 'like', "%{$searchValue}%")
                            ->orWhere($employeeTable . '.employment_status', 'like', "%{$searchValue}%");

                        if (Schema::hasColumn('users', 'phone')) {
                            $q->orWhere('users.phone', 'like', "%{$searchValue}%");
                        }
                    });
                }

                $filteredQuery = clone $query;
                $recordsFiltered = $filteredQuery->count();

                $columns = [
                    0  => $employeeTable . '.id',
                    1  => 'users.name',
                    2  => 'departments.name',
                    3  => 'designations.name',
                    4  => $employeeTable . '.employment_type',
                    5  => 'manager_user.name',
                    6  => $hasAttendanceTime ? 'attendance_times.name' : $employeeTable . '.id',
                    7  => $profileTable . '.profile_status',
                    8  => $employeeTable . '.employee_stage',
                    9  => $employeeTable . '.joining_date',
                    10 => $employeeTable . '.employment_status',
                    11 => $employeeTable . '.id',
                ];

                $orderColumnIndex = (int) $request->input('order.0.column', 1);
                $orderDirection = $request->input('order.0.dir', 'desc') === 'asc' ? 'asc' : 'desc';
                $orderColumn = $columns[$orderColumnIndex] ?? $employeeTable . '.id';

                $employees = $query
                    ->orderBy($orderColumn, $orderDirection)
                    ->offset((int) $request->input('start', 0))
                    ->limit((int) $request->input('length', 10))
                    ->get();

                global $preloadedPassportPhotos;
                $preloadedPassportPhotos = [];
                $empIds = $employees->pluck('id')->toArray();
                if (!empty($empIds) && Schema::hasTable('employee_documents_new') && Schema::hasTable('document_types')) {
                    try {
                        $photos = DB::table('employee_documents_new')
                            ->join('document_types', 'document_types.id', '=', 'employee_documents_new.document_type_id')
                            ->whereIn('employee_documents_new.employee_id', $empIds)
                            ->where(function ($q) {
                                $q->where('document_types.name', 'Passport Size Photo')
                                    ->orWhere('document_types.code', 'passport_size_photo')
                                    ->orWhere('document_types.name', 'Passport Photo')
                                    ->orWhere('document_types.code', 'passport_photo')
                                    ->orWhere('document_types.name', 'Photo')
                                    ->orWhere('document_types.name', 'Passport')
                                    ->orWhere('document_types.name', 'like', '%Passport%Photo%')
                                    ->orWhere('document_types.name', 'like', '%Passport%Size%Photo%');
                            })
                            ->select('employee_documents_new.employee_id', 'employee_documents_new.file_path', 'employee_documents_new.verification_status')
                            ->orderByRaw("CASE WHEN employee_documents_new.verification_status = 'verified' THEN 0 ELSE 1 END")
                            ->orderBy('employee_documents_new.id', 'desc')
                            ->get()
                            ->groupBy('employee_id');

                        foreach ($empIds as $id) {
                            $document = isset($photos[$id]) ? $photos[$id]->first() : null;
                            $preloadedPassportPhotos[$id] = ($document && $document->file_path)
                                ? route('hrms.documents.file', ['path' => $document->file_path])
                                : null;
                        }
                    } catch (\Throwable $e) {
                    }
                }

                $data = $employees->map(function ($employee) {
                    $name = $employee->name ?: '-';
                    $employeeCode = $employee->employee_code ?: 'EMP-' . $employee->id;
                    $initial = resolveEmployeeInitials($employee);
                    $passportPhotoUrl = resolveEmployeePassportPhoto($employee);

                    if ($passportPhotoUrl) {
                        $avatar = '<div class="att-avatar eo-avatar mr-2"><img src="' . e($passportPhotoUrl) . '" alt="' . e($name) . '" onerror="this.style.setProperty(\'display\', \'none\', \'important\'); this.nextElementSibling.style.setProperty(\'display\', \'inline-flex\', \'important\');"><span style="display: none !important;">' . e($initial) . '</span></div>';
                    } else {
                        $avatar = '<div class="att-avatar eo-avatar mr-2"><span>' . e($initial) . '</span></div>';
                    }

                    $employmentType = ucfirst(str_replace('_', ' ', $employee->employment_type ?? '-'));
                    $workMode = strtoupper($employee->work_mode ?? 'WFO');
                    $stage = ucfirst(str_replace('_', ' ', $employee->employee_stage ?? 'Active'));
                    $rawStatus = trim((string) ($employee->employment_status ?? ''));
                    if ($rawStatus !== '') {
                        $status = ucfirst(str_replace('_', ' ', $rawStatus));
                    } else {
                        $status = ((int) ($employee->is_active ?? 1) === 0) ? 'Inactive' : 'Active';
                    }

                    $verifiedDocs = (int) ($employee->verified_documents_count ?? 0);
                    $pendingDocs = (int) ($employee->pending_documents_count ?? 0);
                    $rejectedDocs = (int) ($employee->rejected_documents_count ?? 0);
                    $uploadedDocs = (int) ($employee->uploaded_documents_count ?? 0);

                    if ($rejectedDocs > 0) {
                        $verificationStatus = 'Rejected Docs';
                    } elseif ($pendingDocs > 0) {
                        $verificationStatus = 'Pending Docs';
                    } elseif ($uploadedDocs > 0 && $verifiedDocs >= $uploadedDocs) {
                        $verificationStatus = 'Verified';
                    } else {
                        $verificationStatus = 'Approved';
                    }

                    $manager = $employee->manager_name
                        ? e($employee->manager_name) . '<div class="eo-mini">' . e($employee->manager_code ?? '') . '</div>'
                        : '<span class="text-muted">Not assigned</span>';

                    $actions = '<div class="eo-actions-cell eo-action-menu dropdown">
                    <button class="dropdown-toggle" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <i class="fas fa-ellipsis-v"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-right">';

                    if (Route::has('hrms.employees.manage')) {
                        $actions .= '<a class="dropdown-item" href="' . route('hrms.employees.manage', $employee->id) . '">
                        <i class="fas fa-user-cog"></i> Manage
                    </a>';
                    }

                    if (Route::has('hrms.employees.show')) {
                        $actions .= '<a class="dropdown-item" href="' . route('hrms.employees.show', $employee->id) . '">
                        <i class="fas fa-eye"></i> View
                    </a>';
                    }

                    if (Route::has('hrms.employees.edit')) {
                        $actions .= '<a class="dropdown-item" href="' . route('hrms.employees.edit', $employee->id) . '">
                        <i class="fas fa-edit"></i> Edit
                    </a>';
                    }

                    if (Route::has('hrms.employees.profile.view')) {
                        $actions .= '<a class="dropdown-item" href="' . route('hrms.employees.profile.view', $employee->id) . '">
                        <i class="fas fa-id-card"></i> Profile / Docs
                    </a>';
                    }

                    /** @var UserM|null $authUser */
                    $authUser = Auth::user();
                    $canInitiateExit = $authUser && method_exists($authUser, 'hasPermission')
                        && ($authUser->hasPermission('employee_exit.initiate') || $authUser->hasPermission('employees.update'));
                    if ($canInitiateExit && Route::has('hrms.employees.exit.initiate')) {
                        $actions .= '
                        <button type="button" class="dropdown-item text-warning btn-open-initiate-exit-modal" 
                            data-employee-id="' . $employee->id . '" 
                            data-employee-name="' . e($name) . '" 
                            data-employee-code="' . e($employeeCode) . '" 
                            data-employee-stage="' . e($employee->employee_stage ?? '') . '"
                            data-employment-type="' . e($employee->employment_type ?? '') . '"
                            data-action-url="' . route('hrms.employees.exit.initiate', $employee->id) . '">
                            <i class="fas fa-sign-out-alt"></i> Initiate Exit
                        </button>';
                    }

                    $canDelete = $authUser && (
                        (method_exists($authUser, 'isSuperAdmin') && $authUser->isSuperAdmin())
                        || (method_exists($authUser, 'isHrAdmin') && $authUser->isHrAdmin())
                        || (method_exists($authUser, 'can') && ($authUser->can('employees.delete') || $authUser->can('employees.destroy')))
                    );

                    if ($canDelete && Route::has('hrms.employees.destroy')) {
                        $actions .= '
                        <form action="' . route('hrms.employees.destroy', $employee->id) . '" method="POST" style="margin:0;" onsubmit="var c=prompt(\'Type DELETE EMPLOYEE to permanently delete this wrong/test/duplicate employee.\'); if(c===null){return false;} this.querySelector(\'input[name=confirm_text]\').value=c; return c===\'DELETE EMPLOYEE\';">
                            ' . csrf_field() . '
                            ' . method_field('DELETE') . '
                            <input type="hidden" name="delete_mode" value="permanent">
                            <input type="hidden" name="confirm_text" value="">
                            <button type="submit" class="dropdown-item text-danger">
                                <i class="fas fa-trash"></i> Permanent Delete
                            </button>
                        </form>';
                    }

                    $actions .= '</div></div>';

                    return [
                        'employee' => '
                        <div class="eo-emp">
                            ' . $avatar . '
                            <div>
                                <div class="eo-name">' . e($name) . '</div>
                                <div class="eo-meta">' . e($employeeCode) . '</div>
                                <div class="eo-mini">' . e($employee->email ?? '-') . '</div>
                            </div>
                        </div>',
                        'department' => e($employee->department_name ?? 'General'),
                        'designation' => e($employee->designation_name ?? 'Executive'),
                        'employment_type' => e($employmentType),
                        'work_mode' => e($workMode),
                        'reporting_manager' => $manager,
                        'shift' => e($employee->shift_name ?? 'General Shift'),
                        'verification_status' => e($verificationStatus),
                        'employee_stage' => e($stage),
                        'joining_date' => ! empty($employee->joining_date)
                            ? Carbon::parse($employee->joining_date)->format('d M Y')
                            : '-',
                        'status' => e($status),
                        'actions' => $actions,

                        // Clean raw fields for precise export column mapping
                        'raw_name' => (string) $name,
                        'raw_employee_code' => (string) $employeeCode,
                        'raw_email' => (string) ($employee->email ?? '-'),
                        'raw_department' => (string) ($employee->department_name ?? 'General'),
                        'raw_designation' => (string) ($employee->designation_name ?? 'Executive'),
                        'raw_employment_type' => (string) $employmentType,
                        'raw_work_mode' => (string) $workMode,
                        'raw_manager_name' => (string) ($employee->manager_name ?? 'Not assigned'),
                        'raw_manager_code' => (string) ($employee->manager_code ?? '-'),
                        'raw_shift' => (string) ($employee->shift_name ?? 'General Shift'),
                        'raw_verification_status' => (string) $verificationStatus,
                        'raw_stage' => (string) $stage,
                        'raw_joining_date' => ! empty($employee->joining_date)
                            ? Carbon::parse($employee->joining_date)->format('d M Y')
                            : '-',
                        'raw_status' => (string) $status,
                    ];
                });

                return response()->json([
                    'draw' => (int) $request->draw,
                    'recordsTotal' => $recordsTotal,
                    'recordsFiltered' => $recordsFiltered,
                    'data' => $data,
                ]);
            } catch (\Throwable $e) {
                FacadesLog::error('Employee DataTable Error: ' . $e->getMessage(), [
                    'trace' => $e->getTraceAsString(),
                ]);

                return response()->json([
                    'draw' => (int) $request->draw,
                    'recordsTotal' => 0,
                    'recordsFiltered' => 0,
                    'data' => [],
                    'error' => $e->getMessage(),
                ], 500);
            }
        }

        $employees = (clone $baseQuery)
            ->where($employeeTable . '.employment_status', 'active')
            ->orderByDesc($employeeTable . '.id')
            ->paginate(15);

        $departments = DB::table('departments')
            ->select('id', 'name')
            ->orderBy('name')
            ->get();

        $statsBase = DB::table($employeeTable)
            ->leftJoin($profileTable, $profileTable . '.employee_id', '=', $employeeTable . '.id')
            ->where($employeeTable . '.employment_status', 'active')
            ->where($profileTable . '.is_profile_completed', 1)
            ->where($profileTable . '.profile_status', 'approved');

        if (Schema::hasColumn($employeeTable, 'is_active')) {
            $statsBase->where($employeeTable . '.is_active', 1);
        }

        $stats = [
            'total' => (clone $statsBase)->count(),
            'active' => (clone $statsBase)->count(),
            'probation' => Schema::hasColumn($employeeTable, 'employee_stage')
                ? (clone $statsBase)->where($employeeTable . '.employee_stage', 'probation')->count()
                : 0,
            'remote' => Schema::hasColumn($employeeTable, 'work_mode')
                ? (clone $statsBase)->whereIn($employeeTable . '.work_mode', ['wfh', 'hybrid'])->count()
                : 0,
            'internship' => Schema::hasColumn($employeeTable, 'employee_stage')
                ? (clone $statsBase)->where(function ($q) use ($employeeTable) {
                    $q->where($employeeTable . '.employee_stage', 'internship')
                        ->orWhere($employeeTable . '.employment_type', 'intern');
                })->count()
                : 0,
            'docs_pending' => Schema::hasTable('employee_documents_new')
                ? DB::table('employee_documents_new')
                ->join($employeeTable, $employeeTable . '.id', '=', 'employee_documents_new.employee_id')
                ->leftJoin($profileTable, $profileTable . '.employee_id', '=', $employeeTable . '.id')
                ->where($employeeTable . '.employment_status', 'active')
                ->where($profileTable . '.profile_status', 'approved')
                ->whereIn('employee_documents_new.verification_status', ['pending', 'rejected'])
                ->distinct('employee_documents_new.employee_id')
                ->count('employee_documents_new.employee_id')
                : 0,
        ];

        return view('hrms.employee.employee_directory.index', compact('employees', 'departments', 'stats'));
    }

    public function create()
    {
        $formData = $this->employeeService->createFormData();

        $departments = $formData['departments'];
        $designations = $formData['designations'];
        $reportingManagers = $formData['reportingManagers'];
        $roles = $formData['roles'];
        $attendanceTimes = $formData['attendanceTimes'];
        $nextEmployeeCode = $this->employeeService->generateEmployeeCode($this->employeeTable);

        return view('hrms.employee.employee_onboarding.create', compact(
            'departments',
            'designations',
            'reportingManagers',
            'roles',
            'attendanceTimes',
            'nextEmployeeCode'
        ));
    }

    public function store(StoreEmployeeOnboardingRequest $request)
    {
        $lifecyclePayload = $this->lifecycleService->buildLifecyclePayload($request->all());

        if ($lifecyclePayload['employee_stage'] !== 'internship' && ! $request->joining_date) {
            return back()->withErrors(['joining_date' => 'Joining date is required.'])->withInput();
        }

        if ($lifecyclePayload['employee_stage'] === 'internship') {
            if (! $request->internship_start_date || ! $request->internship_end_date || $request->is_paid_intern === null) {
                return back()->withErrors(['internship_start_date' => 'Internship details are required.'])->withInput();
            }
        }

        DB::beginTransaction();

        try {
            $employeeCode = $this->employeeService->generateEmployeeCode($this->employeeTable, 'OG-EMP-', true);
            $plainPassword = 'Orbosis@' . now()->year;

            $userData = [
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($plainPassword),
                'system_role_id' => $request->system_role_id,
                'is_active' => 1,
                'created_at' => now(),
                'updated_at' => now(),
                'must_change_password' => true,
            ];

            if (Schema::hasColumn('users', 'phone')) {
                $userData['phone'] = $request->phone;
            }

            $userId = DB::table('users')->insertGetId($userData);
            $passwordSetupUrl = null;

            DB::table('user_roles')->updateOrInsert(
                ['user_id' => $userId, 'role_id' => $request->system_role_id],
                ['created_at' => now(), 'updated_at' => now()]
            );

            // Phase 3 - Employee Role Auto Sync
            $employeeRoleId = DB::table('roles')->where('slug', 'employee')->value('id');
            if ($employeeRoleId && (int) $request->system_role_id !== (int) $employeeRoleId) {
                DB::table('user_roles')->updateOrInsert(
                    ['user_id' => $userId, 'role_id' => (int) $employeeRoleId],
                    ['created_at' => now(), 'updated_at' => now()]
                );
            }

            list($shift, $policyId) = $this->resolveShiftAndPolicyBySchedule($request->work_schedule_type, $request->work_mode, $request->employment_type);
            $dbScheduleType = $this->mapScheduleTypeForDb($request->work_schedule_type ?: ($request->work_mode === 'wfh' ? 'wfh' : ($request->employment_type === 'part_time' ? 'part_time' : 'general')));

            $employeeInsertData = [
                'user_id' => $userId,
                'employee_code' => $employeeCode,
                'system_role_id' => $request->system_role_id,
                'department_id' => $request->department_id,
                'designation_id' => $request->designation_id,
                'reporting_manager_employee_id' => $request->reporting_manager_employee_id,
                'employment_type' => $request->employment_type,
                'employee_stage' => $lifecyclePayload['employee_stage'],
                'work_mode' => $request->work_mode,
                'work_schedule_type' => $dbScheduleType,
                'attendance_policy_rule_id' => $policyId,
                'joining_date' => $lifecyclePayload['joining_date'],
                'employment_status' => 'active',
                'probation_months' => $lifecyclePayload['employee_stage'] === 'internship' ? null : ($lifecyclePayload['probation_months'] ?? 3),
                'probation_start_date' => $lifecyclePayload['employee_stage'] === 'internship' ? null : $lifecyclePayload['probation_start_date'],
                'probation_end_date' => $lifecyclePayload['employee_stage'] === 'internship' ? null : $lifecyclePayload['probation_end_date'],
                'confirmation_effective_date' => $lifecyclePayload['employee_stage'] === 'internship' ? null : ($lifecyclePayload['confirmation_effective_date'] ?? null),
                'probation_status' => $lifecyclePayload['employee_stage'] === 'internship' ? null : $lifecyclePayload['probation_status'],
                'internship_start_date' => $lifecyclePayload['internship_start_date'],
                'internship_end_date' => $lifecyclePayload['internship_end_date'],
                'is_paid_intern' => $lifecyclePayload['is_paid_intern'],
                'actual_salary' => $lifecyclePayload['actual_salary'],
                'is_active' => 1,
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if (Schema::hasColumn($this->employeeTable, 'probation_duration_type')) {
                $employeeInsertData['probation_duration_type'] = $lifecyclePayload['employee_stage'] === 'internship' ? null : ($lifecyclePayload['probation_duration_type'] ?? 'months');
            }

            if (Schema::hasColumn($this->employeeTable, 'probation_duration_value')) {
                $employeeInsertData['probation_duration_value'] = $lifecyclePayload['employee_stage'] === 'internship' ? null : ($lifecyclePayload['probation_duration_value'] ?? 3);
            }

            if (Schema::hasColumn($this->employeeTable, 'internship_status')) {
                $employeeInsertData['internship_status'] = $lifecyclePayload['employee_stage'] === 'internship' ? 'active' : null;
            }

            if (Schema::hasColumn($this->employeeTable, 'is_permanent')) {
                $employeeInsertData['is_permanent'] = $lifecyclePayload['employee_stage'] === 'permanent' ? 1 : 0;
            }

            if (Schema::hasColumn($this->employeeTable, 'permanent_at')) {
                $employeeInsertData['permanent_at'] = $lifecyclePayload['employee_stage'] === 'permanent' ? ($lifecyclePayload['confirmation_effective_date'] ?? null) : null;
            }

            if (Schema::hasColumn($this->employeeTable, 'confirmation_date')) {
                $employeeInsertData['confirmation_date'] = $lifecyclePayload['employee_stage'] === 'permanent' ? ($lifecyclePayload['confirmation_effective_date'] ?? null) : null;
            }

            $employeeId = DB::table($this->employeeTable)->insertGetId($employeeInsertData);

            if ($request->filled('reporting_manager_employee_id')) {
                app(ReportingScopeS::class)->assignSupervisor([
                    'supervisor_employee_id' => (int)$request->reporting_manager_employee_id,
                    'employee_id' => (int)$employeeId,
                    'start_date' => $lifecyclePayload['joining_date'] ?: now()->toDateString(),
                ]);
            }

            if ($policyId) {
                DB::table('employee_policy_assignments')->insert([
                    'employee_id' => $employeeId,
                    'policy_type' => 'attendance',
                    'policy_id' => $policyId,
                    'effective_from' => $lifecyclePayload['joining_date'] ?: Carbon::now('Asia/Kolkata')->toDateString(),
                    'is_active' => 1,
                    'assigned_by_user_id' => Auth::id() ?: 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            if ($shift) {
                $this->shiftAssignmentService->assignShift(
                    (int) $employeeId,
                    [
                        'attendance_time_id' => $shift->id,
                        'attendance_policy_rule_id' => $request->attendance_policy_rule_id ?? $request->attendance_policy_id ?? DB::table('employees_new')->where('id', $employeeId)->value('attendance_policy_rule_id'),
                        'work_schedule_type' => $request->work_schedule_type,
                        'punch_allowed_from' => $request->punch_allowed_from,
                        'shift_start_time' => $request->shift_start_time,
                        'late_after_time' => $request->late_after_time,
                        'half_day_after_time' => $request->half_day_after_time,
                        'block_after_time' => $request->block_after_time,
                        'shift_end_time' => $request->shift_end_time,
                        'required_work_minutes' => $request->required_work_minutes,
                        'lunch_minutes' => $request->lunch_minutes,
                        'effective_from' => $lifecyclePayload['joining_date'] ?: Carbon::now('Asia/Kolkata')->toDateString(),
                        'is_active' => 1,
                    ],
                    Auth::id() ?: 1
                );
            }

            $this->salaryHistoryService->syncSalary(
                (int) $employeeId,
                $lifecyclePayload['employee_stage'],
                $lifecyclePayload['actual_salary'],
                $request->salary_effective_from ?: $this->salaryEffectiveDate($lifecyclePayload),
                $this->salaryHistoryReason($lifecyclePayload, $request->salary_change_reason, 'Initial salary'),
                Auth::id()
            );

            DB::table($this->profileTable)->insert([
                'employee_id' => $employeeId,
                'profile_status' => 'pending',
                'is_profile_completed' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->logLifecycle(
                $employeeId,
                'employee created',
                null,
                [
                    'employee_code' => $employeeCode,
                    'employee_stage' => $lifecyclePayload['employee_stage'],
                    'employment_status' => 'active',
                ],
                'Employee onboarding created'
            );

            // Leave allocation is deferred until HR approves the employee profile in approveProfile().

            DB::commit();

            $recipientEmail = trim((string) $request->email);
            if ($recipientEmail === '') {
                FacadesLog::warning('Employee created without credential email dispatch: missing email', [
                    'employee_code' => $employeeCode,
                    'user_id' => $userId,
                    'employee_id' => $employeeId,
                ]);
            } else {
                try {
                    FacadesLog::info('Sending employee credentials', [
                        'email' => $recipientEmail,
                        'employee_code' => $employeeCode,
                        'queue_connection' => config('queue.default'),
                        'mail_mailer' => config('mail.default'),
                    ]);

                    Mail::to($recipientEmail)->queue(new EmployeeCredentialMail(
                        $request->name,
                        $recipientEmail,
                        $employeeCode,
                        $plainPassword,
                        $passwordSetupUrl
                    ));

                    FacadesLog::info('Employee credential mail queued successfully', [
                        'email' => $recipientEmail,
                        'employee_code' => $employeeCode,
                    ]);
                } catch (\Throwable $mailEx) {
                    FacadesLog::error('Employee credential mail dispatch failed', [
                        'employee_code' => $employeeCode,
                        'email' => $recipientEmail,
                        'error' => $mailEx->getMessage(),
                    ]);
                }
            }

            if ($request->action === 'save_profile') {
                return redirect()
                    ->route('hrms.employees.profile.complete', $employeeId)
                    ->with('success', 'Employee created successfully. Please complete the profile details.');
            }

            return redirect()
                ->route('hrms.employees.pending_profiles')
                ->with('success', 'Employee created. Login credentials sent to email.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function manage($employee)
    {
        $employeeData = $this->findEmployeeProfileRecord($employee);
        abort_if(! $employeeData, 404);

        $this->adjustWorkScheduleTypeForView($employeeData);

        $departments = DB::table('departments')->select('id', 'name')->orderBy('name')->get();

        $designationsQuery = DB::table('designations')
            ->select('id', 'name', 'department_id')
            ->where('department_id', $employeeData->department_id);

        if (Schema::hasColumn('designations', 'is_active')) {
            $designationsQuery->where('is_active', 1);
        }

        $designations = $designationsQuery->orderBy('name')->get();

        $rolesQuery = DB::table('roles')->select('id');

        if (Schema::hasColumn('roles', 'name')) {
            $rolesQuery->addSelect('name as display_name');
        } elseif (Schema::hasColumn('roles', 'title')) {
            $rolesQuery->addSelect('title as display_name');
        } else {
            $rolesQuery->addSelect(DB::raw("CONCAT('Role ', id) as display_name"));
        }

        if (Schema::hasColumn('roles', 'status')) {
            $rolesQuery->where('status', 1);
        }

        $roles = $rolesQuery->orderBy('id')->get();

        $currentManagerId = $employeeData->reporting_manager_employee_id;

        $reportingManagers = DB::table($this->employeeTable)
            ->join('users', 'users.id', '=', $this->employeeTable . '.user_id')
            ->leftJoin($this->profileTable, $this->profileTable . '.employee_id', '=', $this->employeeTable . '.id')
            ->select($this->employeeTable . '.id', 'users.name', $this->employeeTable . '.employee_code')
            ->where($this->employeeTable . '.id', '!=', $employee)
            ->where($this->employeeTable . '.employment_status', 'active')
            ->where(function ($query) use ($currentManagerId) {
                $query->where(function ($q) {
                    $q->where($this->profileTable . '.is_profile_completed', 1)
                        ->where($this->profileTable . '.profile_status', 'approved');
                });
                if ($currentManagerId) {
                    $query->orWhere($this->employeeTable . '.id', $currentManagerId);
                }
            })
            ->orderBy('users.name')
            ->get();

        $salaryHistories = DB::table('employee_salary_histories')
            ->leftJoin('users as creator', 'creator.id', '=', 'employee_salary_histories.created_by')
            ->where('employee_salary_histories.employee_id', $employee)
            ->select('employee_salary_histories.*', 'creator.name as creator_name')
            ->orderByDesc('employee_salary_histories.effective_from')
            ->orderByDesc('employee_salary_histories.id')
            ->get();

        // Load employee documents
        $expType = 'fresher';
        $expVal = strtolower(trim((string) ($employeeData->experience_type ?? '')));
        if (in_array($expVal, ['fresher', 'experienced'], true)) {
            $expType = $expVal;
        } else {
            $expText = strtolower(trim((string) ($employeeData->total_experience ?? '')));
            if ($expText !== '' && preg_match('/\d+(\.\d+)?/', $expText, $matches)) {
                $expType = ((float) $matches[0]) > 0 ? 'experienced' : 'fresher';
            }
        }

        $docTypes = collect();
        if (Schema::hasTable('document_types')) {
            $query = DB::table('document_types')->where('scope', 'employee');
            if (Schema::hasColumn('document_types', 'is_active')) {
                $query->where('is_active', 1);
            }
            if (Schema::hasColumn('document_types', 'applies_to')) {
                $query->whereIn('applies_to', ['all', $expType]);
            }
            $docTypes = $query->get();
        }

        $uploadedDocs = collect();
        if (Schema::hasTable('employee_documents_new')) {
            $query = DB::table('employee_documents_new')
                ->leftJoin('users as verifier', 'verifier.id', '=', 'employee_documents_new.verified_by_user_id')
                ->where('employee_documents_new.employee_id', $employee);

            if (Schema::hasColumn('employee_documents_new', 'is_active')) {
                $query->where('employee_documents_new.is_active', 1);
            }

            $uploadedDocs = $query->select('employee_documents_new.*', 'verifier.name as verifier_name')
                ->orderByDesc('employee_documents_new.id')
                ->get();
        }

        $documentsList = [];
        $seenDocTypes = [];
        foreach ($uploadedDocs as $uploaded) {
            $typeKey = $uploaded->document_type_id ?: ('title_' . Str::slug($uploaded->title ?? 'doc'));
            if (isset($seenDocTypes[$typeKey])) {
                continue;
            }
            $seenDocTypes[$typeKey] = true;
            $type = $docTypes->firstWhere('id', $uploaded->document_type_id);
            if (!$type && $uploaded->document_type_id) {
                $type = DB::table('document_types')->where('id', $uploaded->document_type_id)->first();
            }

            $typeName = $type->name ?? $uploaded->title ?? 'Document';
            $typeCode = $type->code ?? null;
            $isMandatory = $type->is_mandatory ?? false;

            $documentsList[] = (object)[
                'id' => $uploaded->id,
                'document_type_id' => $uploaded->document_type_id,
                'document_type_name' => $typeName,
                'code' => $typeCode,
                'is_required' => $isMandatory,
                'title' => $uploaded->title ?: $typeName,
                'file_path' => $uploaded->file_path,
                'file_original_name' => $uploaded->file_original_name,
                'verification_status' => $uploaded->verification_status,
                'rejection_reason' => $uploaded->rejection_reason,
                'verified_at' => $uploaded->verified_at,
                'verified_by_user_id' => $uploaded->verified_by_user_id,
                'verifier_name' => $uploaded->verifier_name,
                'uploaded_at' => $uploaded->created_at ?? null,
                'created_at' => $uploaded->created_at ?? null,
                'is_uploaded' => true,
            ];
        }

        $employeeDocuments = collect($documentsList);
        $attendanceTimes = DB::table('attendance_times')->where('is_active', 1)->orderBy('id')->get();

        $activeShiftTiming = DB::table('employee_shift_timings')
            ->where('employee_id', $employeeData->id)
            ->where('is_active', 1)
            ->first();

        $shiftHistory = DB::table('employee_shift_timings')
            ->leftJoin('attendance_times', 'attendance_times.id', '=', 'employee_shift_timings.attendance_time_id')
            ->where('employee_shift_timings.employee_id', $employeeData->id)
            ->select('employee_shift_timings.*', 'attendance_times.name as shift_name')
            ->orderByDesc('employee_shift_timings.effective_from')
            ->orderByDesc('employee_shift_timings.id')
            ->get();

        return view('hrms.employee.employee_directory.manage', compact(
            'employeeData',
            'departments',
            'designations',
            'roles',
            'reportingManagers',
            'salaryHistories',
            'employeeDocuments',
            'attendanceTimes',
            'activeShiftTiming',
            'shiftHistory'
        ));
    }

    public function manageUpdate(UpdateManageEmployeeRequest $request, $employee)
    {
        $employeeData = DB::table($this->employeeTable)->where('id', $employee)->first();
        abort_if(! $employeeData, 404);

        $input = $request->all();
        $probOption = $input['probation_duration_option'] ?? null;
        if ($probOption === '6_months') {
            $input['probation_duration_type'] = 'months';
            $input['probation_duration_value'] = 6;
            $input['probation_months'] = 6;
        } elseif ($probOption === '3_months') {
            $input['probation_duration_type'] = 'months';
            $input['probation_duration_value'] = 3;
            $input['probation_months'] = 3;
        } elseif ($probOption === 'custom' || !empty($input['probation_duration_value']) || !empty($input['custom_duration_value'])) {
            $val = max(1, (int) ($input['probation_duration_value'] ?? ($input['custom_duration_value'] ?? 1)));
            $unit = strtolower((string) ($input['probation_duration_type'] ?? ($input['custom_duration_unit'] ?? 'months')));
            $input['probation_duration_value'] = $val;
            $input['probation_duration_type'] = $unit;
            $input['probation_months'] = $val;
        }

        $lifecyclePayload = $this->lifecycleService->buildLifecyclePayload(
            $input,
            $employeeData->probation_status,
            $employeeData->employee_stage ?? null,
            true
        );

        if (($employeeData->employee_stage ?? null) === 'permanent') {
            $persistedPermanentDate = $employeeData->confirmation_effective_date
                ?: $employeeData->confirmation_date
                ?: $employeeData->permanent_at;
            if ($persistedPermanentDate) {
                $lifecyclePayload['confirmation_effective_date'] = Carbon::parse(
                    $persistedPermanentDate,
                    'Asia/Kolkata'
                )->toDateString();
            }
        }

        $wasOnProbation = ($employeeData->employee_stage ?? null) === 'probation';
        $activationRequested = $wasOnProbation && $lifecyclePayload['employee_stage'] === 'permanent';
        $expiryStatusEligible = ! in_array($employeeData->probation_status, ['completed', 'confirmed', 'extended', 'scheduled_permanent'], true);
        $expiryDate = $lifecyclePayload['probation_end_date'] ?: ($employeeData->probation_end_date ?? null);
        $autoExpiryActivation = $wasOnProbation
            && ! $activationRequested
            && $expiryStatusEligible
            && $expiryDate
            && Carbon::parse($expiryDate, 'Asia/Kolkata')->lt(Carbon::today('Asia/Kolkata'));
        $activationThroughLifecycle = $activationRequested || $autoExpiryActivation;
        $activationEffectiveDate = $activationRequested
            ? ($lifecyclePayload['confirmation_effective_date'] ?: $employeeData->confirmation_effective_date ?: $employeeData->confirmation_date)
            : null;

        if ($lifecyclePayload['employee_stage'] !== 'internship' && ! $request->joining_date) {
            return back()->withErrors(['joining_date' => 'Joining date is required.'])->withInput();
        }

        if ($lifecyclePayload['employee_stage'] === 'internship') {
            if (! $request->internship_start_date || ! $request->internship_end_date || $request->is_paid_intern === null) {
                return back()->withErrors(['internship_start_date' => 'Internship details are required.'])->withInput();
            }
        }

        DB::beginTransaction();

        try {
            $lockedLifecycleState = DB::table($this->employeeTable)
                ->where('id', $employee)
                ->lockForUpdate()
                ->first(['employee_stage', 'probation_status', 'probation_end_date', 'confirmation_effective_date']);
            if (
                ! $lockedLifecycleState
                || ($lockedLifecycleState->employee_stage ?? null) !== ($employeeData->employee_stage ?? null)
                || ($lockedLifecycleState->probation_status ?? null) !== ($employeeData->probation_status ?? null)
                || ($lockedLifecycleState->probation_end_date ?? null) !== ($employeeData->probation_end_date ?? null)
                || ($lockedLifecycleState->confirmation_effective_date ?? null) !== ($employeeData->confirmation_effective_date ?? null)
            ) {
                throw new RuntimeException('Employee lifecycle changed while this profile was being edited. Reload the employee and try again.');
            }

            $userUpdateData = [
                'name' => $request->name,
                'email' => $request->email,
                'system_role_id' => $request->system_role_id,
                'is_active' => in_array($request->employment_status, ['active', 'notice_period'], true) ? 1 : 0,
                'updated_at' => now(),
            ];

            if (Schema::hasColumn('users', 'phone')) {
                $userUpdateData['phone'] = $request->phone;
            }

            $oldSystemRoleId = (int) DB::table('users')->where('id', $employeeData->user_id)->value('system_role_id');

            DB::table('users')->where('id', $employeeData->user_id)->update($userUpdateData);

            // Phase 3 - Employee Role Auto Sync (additive, do not delete existing roles)
            $employeeRoleId = DB::table('roles')->where('slug', 'employee')->value('id');

            if ($oldSystemRoleId > 0 && $oldSystemRoleId !== (int) $request->system_role_id) {
                if (!$employeeRoleId || $oldSystemRoleId !== (int) $employeeRoleId) {
                    DB::table('user_roles')
                        ->where('user_id', $employeeData->user_id)
                        ->where('role_id', $oldSystemRoleId)
                        ->delete();
                }
            }

            DB::table('user_roles')->updateOrInsert(
                ['user_id' => $employeeData->user_id, 'role_id' => (int) $request->system_role_id],
                ['created_at' => now(), 'updated_at' => now()]
            );

            if ($employeeRoleId && (int) $request->system_role_id !== (int) $employeeRoleId) {
                DB::table('user_roles')->updateOrInsert(
                    ['user_id' => $employeeData->user_id, 'role_id' => (int) $employeeRoleId],
                    ['created_at' => now(), 'updated_at' => now()]
                );
            }

            list($oldShift, $oldPolicyId) = $this->resolveShiftAndPolicyBySchedule($employeeData->work_schedule_type, $employeeData->work_mode, $employeeData->employment_type);
            list($newShift, $newPolicyId) = $this->resolveShiftAndPolicyBySchedule($request->work_schedule_type, $request->work_mode, $request->employment_type);
            $dbScheduleType = $this->mapScheduleTypeForDb($request->work_schedule_type ?: ($request->work_mode === 'wfh' ? 'wfh' : ($request->employment_type === 'part_time' ? 'part_time' : 'general')));

            $isInternshipStage = $lifecyclePayload['employee_stage'] === 'internship';

            if ($isInternshipStage) {

                $probationStartDate = null;
                $probationEndDate = null;
                $confirmationEffectiveDate = null;
                $probationStatus = null;
                $probationMonths = null;
                $probationDurationType = null;
                $probationDurationValue = null;
            } else {

                $probationStartDate = $lifecyclePayload['probation_start_date'] ?: ($employeeData->probation_start_date ?? null);
                $probationEndDate = $lifecyclePayload['probation_end_date'] ?: ($employeeData->probation_end_date ?? null);
                $confirmationEffectiveDate = $lifecyclePayload['confirmation_effective_date'] ?: ($employeeData->confirmation_effective_date ?? null);
                $probationStatus = $lifecyclePayload['probation_status'] ?: ($employeeData->probation_status ?? 'pending');
                $probationMonths = $lifecyclePayload['probation_months'] ?? ($employeeData->probation_months ?? null);
                $probationDurationType = $lifecyclePayload['probation_duration_type'] ?? ($employeeData->probation_duration_type ?? 'months');
                $probationDurationValue = $lifecyclePayload['probation_duration_value'] ?? ($employeeData->probation_duration_value ?? null);
            }

            $employeeUpdateData = [
                'system_role_id' => $request->system_role_id,
                'department_id' => $request->department_id,
                'designation_id' => $request->designation_id,
                'employment_type' => $request->employment_type,
                'employee_stage' => $lifecyclePayload['employee_stage'],
                'work_mode' => $request->work_mode,
                'work_schedule_type' => $dbScheduleType,
                'attendance_policy_rule_id' => $newPolicyId,
                'employment_status' => $request->employment_status,
                'joining_date' => $request->filled('joining_date') ? $request->joining_date : ($lifecyclePayload['joining_date'] ?: $employeeData->joining_date),
                'relieving_date' => $request->filled('relieving_date') ? $request->relieving_date : ($lifecyclePayload['relieving_date'] ?: $employeeData->relieving_date),
                'probation_start_date' => $probationStartDate,
                'probation_end_date' => $probationEndDate,
                'confirmation_effective_date' => $confirmationEffectiveDate,
                'probation_status' => $probationStatus,
                'probation_months' => $probationMonths,
                'internship_start_date' => $lifecyclePayload['internship_start_date'],
                'internship_end_date' => $lifecyclePayload['internship_end_date'],
                'is_paid_intern' => $request->has('is_paid_intern') && $request->is_paid_intern !== null ? $request->is_paid_intern : ($lifecyclePayload['is_paid_intern'] ?? $employeeData->is_paid_intern),
                'actual_salary' => $request->filled('actual_salary') ? $request->actual_salary : ($lifecyclePayload['actual_salary'] ?: $employeeData->actual_salary),
                'is_active' => in_array($request->employment_status, ['active', 'notice_period'], true) ? 1 : 0,
                'updated_by' => Auth::id(),
                'updated_at' => now(),
            ];

            if (Schema::hasColumn($this->employeeTable, 'probation_duration_type')) {
                $employeeUpdateData['probation_duration_type'] = $probationDurationType;
            }

            if (Schema::hasColumn($this->employeeTable, 'probation_duration_value')) {
                $employeeUpdateData['probation_duration_value'] = $probationDurationValue;
            }

            if (Schema::hasColumn($this->employeeTable, 'confirmation_date')) {
                if (! $activationRequested) {
                    $employeeUpdateData['confirmation_date'] = $lifecyclePayload['employee_stage'] === 'permanent' ? ($confirmationEffectiveDate ?? null) : null;
                }
            }

            if (Schema::hasColumn($this->employeeTable, 'internship_status')) {
                $employeeUpdateData['internship_status'] = $lifecyclePayload['employee_stage'] === 'internship'
                    ? ($employeeData->internship_status ?: 'active')
                    : $employeeData->internship_status;
            }

            if (Schema::hasColumn($this->employeeTable, 'is_permanent')) {
                $employeeUpdateData['is_permanent'] = $lifecyclePayload['employee_stage'] === 'permanent' ? 1 : 0;
            }

            if (Schema::hasColumn($this->employeeTable, 'permanent_at')) {
                if (! $activationRequested) {
                    $employeeUpdateData['permanent_at'] = $lifecyclePayload['employee_stage'] === 'permanent' ? ($confirmationEffectiveDate ?? null) : null;
                }
            }

            if ($request->has('reporting_manager_employee_id')) {
                $newManagerId = $request->filled('reporting_manager_employee_id') ? (int)$request->reporting_manager_employee_id : null;
                $oldManagerId = DB::table($this->employeeTable)->where('id', $employee)->value('reporting_manager_employee_id');

                $employeeUpdateData['reporting_manager_employee_id'] = $newManagerId;

                if ($newManagerId && $newManagerId !== (int)$oldManagerId) {
                    app(ReportingScopeS::class)->assignSupervisor([
                        'supervisor_employee_id' => $newManagerId,
                        'employee_id' => (int)$employee,
                        'start_date' => now()->toDateString(),
                    ]);
                } elseif (!$newManagerId && $oldManagerId) {
                    app(ReportingScopeS::class)->relieveEmployeeByEmpId((int)$employee);
                }
            }

            DB::table($this->employeeTable)->where('id', $employee)->update($employeeUpdateData);


            $empModel = EmployeeM::find($employee);
            $isProfileApproved = DB::table($this->profileTable)
                ->where('employee_id', $employee)
                ->where('profile_status', 'approved')
                ->exists();

            if ($empModel && $isProfileApproved && ! $activationThroughLifecycle) {
                $allocationYear = (int) Carbon::now('Asia/Kolkata')->year;
                $isPermanent = strtolower((string) $empModel->employee_stage) === 'permanent';
                $currentAllocationExists = LeaveAllocationM::query()
                    ->where('employee_id', $empModel->id)
                    ->where('year', $allocationYear)
                    ->exists();

                if (! $isPermanent || ! $currentAllocationExists) {
                    $this->leaveAllocationService->generateForEmployee(
                        $empModel,
                        $allocationYear,
                        Auth::id(),
                        $empModel->employee_stage
                    );
                }
            }

            if (($oldPolicyId !== $newPolicyId || !DB::table('employee_policy_assignments')->where('employee_id', $employee)->where('policy_type', 'attendance')->where('is_active', 1)->exists()) && $newPolicyId) {
                $today = Carbon::now('Asia/Kolkata')->toDateString();
                $yesterday = Carbon::now('Asia/Kolkata')->subDay()->toDateString();

                // Deactivate/end existing active assignments
                $activeAssignments = DB::table('employee_policy_assignments')
                    ->where('employee_id', $employee)
                    ->where('policy_type', 'attendance')
                    ->where('is_active', 1)
                    ->get();

                foreach ($activeAssignments as $assignment) {
                    if ($assignment->effective_from && Carbon::parse($assignment->effective_from)->gte(Carbon::parse($today))) {
                        // Starts today or in future - delete it
                        DB::table('employee_policy_assignments')
                            ->where('id', $assignment->id)
                            ->delete();
                    } else {
                        // Ends yesterday and deactivated
                        DB::table('employee_policy_assignments')
                            ->where('id', $assignment->id)
                            ->update([
                                'is_active' => 0,
                                'effective_to' => $yesterday,
                                'updated_at' => now(),
                            ]);
                    }
                }

                // Insert new assignment starting today
                DB::table('employee_policy_assignments')->insert([
                    'employee_id' => $employee,
                    'policy_type' => 'attendance',
                    'policy_id' => $newPolicyId,
                    'effective_from' => $today,
                    'is_active' => 1,
                    'assigned_by_user_id' => Auth::id() ?: 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            if ($newShift) {
                $shiftResult = $this->shiftAssignmentService->assignShift(
                    (int) $employee,
                    [
                        'attendance_time_id' => $newShift->id,
                        'attendance_policy_rule_id' => $request->attendance_policy_rule_id ?? $request->attendance_policy_id ?? DB::table('employees_new')->where('id', $employee)->value('attendance_policy_rule_id'),
                        'work_schedule_type' => $request->work_schedule_type,
                        'punch_allowed_from' => $request->punch_allowed_from,
                        'shift_start_time' => $request->shift_start_time,
                        'late_after_time' => $request->late_after_time,
                        'half_day_after_time' => $request->half_day_after_time,
                        'block_after_time' => $request->block_after_time,
                        'shift_end_time' => $request->shift_end_time,
                        'required_work_minutes' => $request->required_work_minutes,
                        'lunch_minutes' => $request->lunch_minutes,
                        'effective_from' => $request->shift_effective_from,
                        'is_active' => 1,
                    ],
                    Auth::id() ?: 1
                );

                if (!empty($shiftResult['warning'])) {
                    session()->flash('warning', $shiftResult['warning']);
                }
            }

            $oldSalary = round((float)($employeeData->actual_salary ?? 0), 2);
            $newSalary = round((float)($lifecyclePayload['actual_salary'] ?? 0), 2);

            $shouldSyncSalary =
                $oldSalary !== $newSalary
                || $request->filled('salary_effective_from')
                || $request->filled('salary_change_reason');

            if ($shouldSyncSalary && ! $activationThroughLifecycle) {
                $this->salaryHistoryService->syncSalary(
                    (int) $employee,
                    $lifecyclePayload['employee_stage'],
                    $lifecyclePayload['actual_salary'],
                    $request->salary_effective_from ?: $this->salaryEffectiveDate($lifecyclePayload),
                    $this->salaryHistoryReason($lifecyclePayload, $request->salary_change_reason, 'Salary update'),
                    Auth::id()
                );
            }

            if ($activationThroughLifecycle) {
                $this->lifecycleService->activatePermanent(
                    new EmployeeM(['id' => (int) $employee]),
                    (string) ($activationEffectiveDate ?: ''),
                    $activationRequested ? 'manual' : 'auto_expiry',
                    Auth::id()
                );
            }

            $oldProfile = DB::table($this->profileTable)->where('employee_id', $employee)->first();

            $oldStatus = $oldProfile->profile_status ?? 'pending';
            $oldCompleted = (int)($oldProfile->is_profile_completed ?? 0);

            $profileData = [
                'employee_id' => $employee,
                'date_of_birth' => $request->filled('date_of_birth') ? $request->date_of_birth : ($oldProfile->date_of_birth ?? null),
                'gender' => $request->filled('gender') ? $request->gender : ($oldProfile->gender ?? null),
                'address' => $request->filled('address') ? $request->address : ($oldProfile->address ?? null),
                'highest_qualification' => $request->filled('highest_qualification') ? $request->highest_qualification : ($oldProfile->highest_qualification ?? null),
                'cgpa_percentage' => $request->filled('cgpa_percentage') ? $request->cgpa_percentage : ($oldProfile->cgpa_percentage ?? null),
                'total_experience' => $request->filled('total_experience') ? $request->total_experience : ($oldProfile->total_experience ?? null),
                'emergency_contact_number' => $request->filled('emergency_contact_number') ? $request->emergency_contact_number : ($oldProfile->emergency_contact_number ?? null),
                'bank_account_no' => $request->filled('bank_account_no') ? $request->bank_account_no : ($oldProfile->bank_account_no ?? null),
                'bank_account_type' => $request->filled('bank_account_type') ? $request->bank_account_type : ($oldProfile->bank_account_type ?? null),
                'bank_holder_name' => $request->filled('bank_holder_name') ? $request->bank_holder_name : ($oldProfile->bank_holder_name ?? null),
                'ifsc_code' => $request->filled('ifsc_code') ? strtoupper($request->ifsc_code) : ($oldProfile->ifsc_code ?? null),
                'bank_branch' => $request->filled('bank_branch') ? $request->bank_branch : ($oldProfile->bank_branch ?? null),
                'profile_image' => $oldProfile->profile_image ?? null,
                'resume_file' => $oldProfile->resume_file ?? null,

                // Preserve existing approval state on admin manage update.
                'profile_status' => $oldStatus,
                'is_profile_completed' => $oldCompleted,
                'profile_completed_at' => $oldProfile->profile_completed_at ?? null,
                'rejection_reason' => $oldProfile->rejection_reason ?? null,
                'updated_at' => now(),
            ];

            if ($oldProfile && $oldStatus === 'approved') {
                $profileData['approved_by_user_id'] = $oldProfile->approved_by_user_id ?? null;
                $profileData['approved_at'] = $oldProfile->approved_at ?? null;
            } else {
                $profileData['approved_by_user_id'] = null;
                $profileData['approved_at'] = null;
            }

            if (! $oldProfile) {
                $profileData['profile_status'] = 'submitted';
                $profileData['is_profile_completed'] = 0;
                $profileData['profile_completed_at'] = null;
                $profileData['approved_by_user_id'] = null;
                $profileData['approved_at'] = null;
                $profileData['rejection_reason'] = null;
                $profileData['created_at'] = now();
            }

            $fileService = app(EmployeeFileS::class);

            if ($request->hasFile('profile_image')) {
                $profileData['profile_image'] = $fileService->upload(
                    $request->file('profile_image'),
                    $employee,
                    $employeeData->employee_code,
                    'profile'
                );
            }

            if ($request->hasFile('resume_file')) {
                $profileData['resume_file'] = $fileService->upload(
                    $request->file('resume_file'),
                    $employee,
                    $employeeData->employee_code,
                    'resume'
                );
            }

            DB::table($this->profileTable)->updateOrInsert(
                ['employee_id' => $employee],
                $profileData
            );

            $this->logLifecycle(
                $employee,
                'employee updated',
                $employeeData,
                $employeeUpdateData,
                'Employee details updated'
            );

            DB::commit();

            return redirect()
                ->route('hrms.employees.manage', $employee)
                ->with('success', 'Employee details updated successfully.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show($employee)
    {
        $employeeData = $this->findEmployeeProfileRecord($employee);

        abort_if(! $employeeData, 404);

        $this->adjustWorkScheduleTypeForView($employeeData);

        $salaryHistories = DB::table('employee_salary_histories')
            ->leftJoin('users as creator', 'creator.id', '=', 'employee_salary_histories.created_by')
            ->where('employee_salary_histories.employee_id', $employee)
            ->select('employee_salary_histories.*', 'creator.name as creator_name')
            ->orderByDesc('employee_salary_histories.effective_from')
            ->orderByDesc('employee_salary_histories.id')
            ->get();

        // 1. Calculate experience type
        $expType = 'fresher';
        $expVal = strtolower(trim((string) ($employeeData->experience_type ?? '')));
        if (in_array($expVal, ['fresher', 'experienced'], true)) {
            $expType = $expVal;
        } else {
            $expText = strtolower(trim((string) ($employeeData->total_experience ?? '')));
            if ($expText !== '' && preg_match('/\d+(\.\d+)?/', $expText, $matches)) {
                $expType = ((float) $matches[0]) > 0 ? 'experienced' : 'fresher';
            }
        }

        // 2. Fetch all active document types for scope = employee
        $docTypes = collect();
        if (Schema::hasTable('document_types')) {
            $query = DB::table('document_types')->where('scope', 'employee');
            if (Schema::hasColumn('document_types', 'is_active')) {
                $query->where('is_active', 1);
            }
            if (Schema::hasColumn('document_types', 'applies_to')) {
                $query->whereIn('applies_to', ['all', $expType]);
            }
            $docTypes = $query->get();
        }

        // 3. Fetch uploaded documents
        $uploadedDocs = collect();
        if (Schema::hasTable('employee_documents_new')) {
            $query = DB::table('employee_documents_new')
                ->leftJoin('users as verifier', 'verifier.id', '=', 'employee_documents_new.verified_by_user_id')
                ->where('employee_documents_new.employee_id', $employee);

            if (Schema::hasColumn('employee_documents_new', 'is_active')) {
                $query->where('employee_documents_new.is_active', 1);
            }

            $uploadedDocs = $query->select('employee_documents_new.*', 'verifier.name as verifier_name')
                ->orderByDesc('employee_documents_new.id')
                ->get();
        }

        // 4. Map only latest active uploaded document per document_type_id
        $documentsList = [];
        $seenDocTypes = [];
        foreach ($uploadedDocs as $uploaded) {
            $typeKey = $uploaded->document_type_id ?: ('title_' . Str::slug($uploaded->title ?? 'doc'));
            if (isset($seenDocTypes[$typeKey])) {
                continue;
            }
            $seenDocTypes[$typeKey] = true;
            // Find corresponding document type if it exists
            $type = $docTypes->firstWhere('id', $uploaded->document_type_id);
            if (!$type && $uploaded->document_type_id) {
                $type = DB::table('document_types')->where('id', $uploaded->document_type_id)->first();
            }

            $typeName = $type->name ?? $uploaded->title ?? 'Document';
            $typeCode = $type->code ?? null;
            $isMandatory = $type->is_mandatory ?? false;

            $documentsList[] = [
                'id' => $uploaded->id,
                'document_type_id' => $uploaded->document_type_id,
                'name' => $typeName,
                'code' => $typeCode,
                'is_mandatory' => $isMandatory,
                'title' => $uploaded->title ?: $typeName,
                'file_path' => $uploaded->file_path,
                'file_original_name' => $uploaded->file_original_name,
                'verification_status' => $uploaded->verification_status,
                'rejection_reason' => $uploaded->rejection_reason,
                'verified_at' => $uploaded->verified_at,
                'verified_by_user_id' => $uploaded->verified_by_user_id,
                'verifier_name' => $uploaded->verifier_name,
                'uploaded_at' => $uploaded->created_at ?? null,
                'is_uploaded' => true,
            ];
        }

        $documents = collect($documentsList);

        return view('hrms.employee.employee_directory.show', compact('employeeData', 'salaryHistories', 'documents'));
    }

    public function edit($employee)
    {
        $employeeData = $this->findEmployeeProfileRecord($employee);

        abort_if(! $employeeData, 404);

        $this->adjustWorkScheduleTypeForView($employeeData);

        $formData = $this->employeeService->createFormData($employeeData->reporting_manager_employee_id);

        $departments = $formData['departments'];
        $designations = $formData['designations'];
        $reportingManagers = $formData['reportingManagers'];
        $roles = $formData['roles'];
        $attendanceTimes = $formData['attendanceTimes'];

        $activeShiftTiming = DB::table('employee_shift_timings')
            ->where('employee_id', $employeeData->id)
            ->where('is_active', 1)
            ->first();

        return view('hrms.employee.employee_onboarding.edit', compact(
            'employeeData',
            'departments',
            'designations',
            'reportingManagers',
            'roles',
            'attendanceTimes',
            'activeShiftTiming'
        ));
    }

    public function update(UpdateManageEmployeeRequest $request, $employee)
    {
        return $this->manageUpdate($request, $employee);
    }

    public function pendingProfiles(Request $request)
    {
        $documentStats = DB::table('employee_documents_new')
            ->select(
                'employee_id',
                DB::raw('COUNT(*) as uploaded_documents_count'),
                DB::raw("SUM(CASE WHEN verification_status = 'verified' THEN 1 ELSE 0 END) as verified_documents_count"),
                DB::raw("SUM(CASE WHEN verification_status = 'pending' THEN 1 ELSE 0 END) as pending_documents_count"),
                DB::raw("SUM(CASE WHEN verification_status = 'rejected' THEN 1 ELSE 0 END) as rejected_documents_count")
            )
            ->groupBy('employee_id');

        $baseQuery = DB::table($this->employeeTable)
            ->join('users', 'users.id', '=', $this->employeeTable . '.user_id')
            ->leftJoin('departments', 'departments.id', '=', $this->employeeTable . '.department_id')
            ->leftJoin('designations', 'designations.id', '=', $this->employeeTable . '.designation_id')
            ->leftJoin($this->profileTable, $this->profileTable . '.employee_id', '=', $this->employeeTable . '.id')
            ->leftJoinSub($documentStats, 'doc_stats', function ($join) {
                $join->on('doc_stats.employee_id', '=', $this->employeeTable . '.id');
            })
            ->where($this->employeeTable . '.employment_status', 'active')
            ->where(function ($q) {
                $q->whereNull($this->profileTable . '.id')
                    ->orWhere($this->profileTable . '.is_profile_completed', 0)
                    ->orWhereIn($this->profileTable . '.profile_status', ['pending', 'submitted', 'rejected'])
                    ->orWhereRaw('COALESCE(doc_stats.pending_documents_count, 0) > 0')
                    ->orWhereRaw('COALESCE(doc_stats.rejected_documents_count, 0) > 0');
            })
            ->select(
                $this->employeeTable . '.id',
                $this->employeeTable . '.employee_code',
                'users.name',
                'users.email',
                'departments.name as department_name',
                'designations.name as designation_name',
                DB::raw("COALESCE({$this->profileTable}.profile_status, 'pending') as profile_status"),
                DB::raw("COALESCE({$this->profileTable}.is_profile_completed, 0) as is_profile_completed"),
                DB::raw('COALESCE(doc_stats.uploaded_documents_count, 0) as uploaded_documents_count'),
                DB::raw('COALESCE(doc_stats.verified_documents_count, 0) as verified_documents_count'),
                DB::raw('COALESCE(doc_stats.pending_documents_count, 0) as pending_documents_count'),
                DB::raw('COALESCE(doc_stats.rejected_documents_count, 0) as rejected_documents_count'),
                $this->profileTable . '.updated_at'
            );

        if ($request->has('ajax_table') || $request->ajax()) {
            try {
                $query = clone $baseQuery;

                if ($request->filled('department')) {
                    $query->where($this->employeeTable . '.department_id', $request->department);
                }

                if ($request->filled('status')) {
                    $status = $request->status;
                    if ($status === 'pending') {
                        $query->where(function ($q) {
                            $q->whereNull($this->profileTable . '.profile_status')
                                ->orWhere($this->profileTable . '.profile_status', 'pending');
                        });
                    } else {
                        $query->where($this->profileTable . '.profile_status', $status);
                    }
                }

                $totalQuery = clone $baseQuery;
                $recordsTotal = $totalQuery->count();

                $searchValue = $request->input('search.value');
                if (!empty($searchValue)) {
                    $query->where(function ($q) use ($searchValue) {
                        $q->where('users.name', 'like', "%{$searchValue}%")
                            ->orWhere('users.email', 'like', "%{$searchValue}%")
                            ->orWhere($this->employeeTable . '.employee_code', 'like', "%{$searchValue}%")
                            ->orWhere('departments.name', 'like', "%{$searchValue}%")
                            ->orWhere('designations.name', 'like', "%{$searchValue}%");
                    });
                }

                $filteredQuery = clone $query;
                $recordsFiltered = $filteredQuery->count();

                $columns = [
                    0 => $this->employeeTable . '.id',
                    1 => 'users.name',
                    2 => $this->employeeTable . '.employee_code',
                    3 => 'departments.name',
                    4 => 'designations.name',
                    5 => DB::raw("COALESCE({$this->profileTable}.profile_status, 'pending')"),
                    6 => $this->profileTable . '.is_profile_completed',
                    7 => $this->profileTable . '.updated_at',
                    8 => $this->employeeTable . '.id',
                ];

                $orderColumnIndex = (int) $request->input('order.0.column', 0);
                $orderDirection = $request->input('order.0.dir', 'desc') === 'asc' ? 'asc' : 'desc';
                $orderColumn = $columns[$orderColumnIndex] ?? $this->employeeTable . '.id';

                $start = (int) $request->input('start', 0);
                $length = (int) $request->input('length', 25);

                $employees = $query
                    ->orderBy($orderColumn, $orderDirection)
                    ->offset($start)
                    ->limit($length)
                    ->get();

                $data = $employees->map(function ($emp, $idx) use ($start) {
                    $status = $emp->profile_status ?? 'pending';
                    $statusClass = match ($status) {
                        'submitted' => 'status-submitted',
                        'approved' => 'status-approved',
                        'rejected' => 'status-rejected',
                        default => 'status-pending',
                    };
                    $statusLabel = match ($status) {
                        'submitted' => 'Submitted',
                        'approved' => 'Approved',
                        'rejected' => 'Rejected',
                        default => 'Pending',
                    };

                    $name = $emp->name ?? 'Employee';
                    $email = $emp->email ?? '-';
                    $code = $emp->employee_code ?? '-';
                    $department = $emp->department_name ?? '-';
                    $designation = $emp->designation_name ?? '-';
                    $updated = !empty($emp->updated_at) ? Carbon::parse($emp->updated_at)->diffForHumans() : 'Not updated';

                    // Employee cell (name & email)
                    $employeeHtml = '<div class="emp-cell"><div class="emp-info"><div class="emp-name">' . e($name) . '</div><div class="emp-email">' . e($email) . '</div></div></div>';

                    // Code badge
                    $codeHtml = '<span class="code-badge">' . e($code) . '</span>';

                    // Status badge
                    $statusHtml = '<span class="status-badge ' . $statusClass . '"><i class="fas fa-circle"></i> ' . $statusLabel . '</span>';

                    // Approve Cell
                    if ($status === 'approved') {
                        $approveHtml = '<span class="lock-badge"><i class="fas fa-lock"></i> Approved</span>';
                    } elseif ($status === 'submitted') {
                        $approveHtml = '<div class="complete-cell"><label class="complete-switch" title="Approve Profile"><input type="checkbox" class="profile-approve-toggle" data-form-id="approveForm' . $emp->id . '"><span class="slider"></span></label><form id="approveForm' . $emp->id . '" action="' . route('hrms.employees.profile.approve', $emp->id) . '" method="POST" class="d-none">' . csrf_field() . '</form></div>';
                    } else {
                        $approveHtml = '<span class="lock-badge"><i class="fas fa-clock"></i> Pending</span>';
                    }

                    // Actions Cell (3-Dot Dropdown Menu)
                    $actionsHtml = '<div class="eo-actions-cell eo-action-menu dropdown text-center">
                    <button class="dropdown-toggle" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="Actions">
                        <i class="fas fa-ellipsis-v"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-right">';

                    if (Route::has('hrms.employees.profile.view')) {
                        $actionsHtml .= '<a class="dropdown-item" href="' . route('hrms.employees.profile.view', $emp->id) . '">
                            <i class="fas fa-eye text-primary"></i> View Profile
                        </a>';
                    }
                    if (Route::has('hrms.employees.edit')) {
                        $actionsHtml .= '<a class="dropdown-item" href="' . route('hrms.employees.edit', $emp->id) . '">
                            <i class="fas fa-edit text-warning"></i> Edit Onboarding
                        </a>';
                    }
                    if ($status !== 'approved' && Route::has('hrms.employees.profile.reject')) {
                        $actionsHtml .= '<button type="button" class="dropdown-item text-danger reject-profile-btn" data-form-id="rejectForm' . $emp->id . '">
                            <i class="fas fa-times text-danger"></i> Reject Profile
                        </button><form id="rejectForm' . $emp->id . '" action="' . route('hrms.employees.profile.reject', $emp->id) . '" method="POST" class="d-none">' . csrf_field() . '<input type="hidden" name="rejection_reason" class="reject-reason-input"></form>';
                    }

                    $authUser = Auth::user();
                    $canDelete = $authUser && (
                        (method_exists($authUser, 'isSuperAdmin') && $authUser->isSuperAdmin())
                        || (method_exists($authUser, 'isHrAdmin') && $authUser->isHrAdmin())
                        || (method_exists($authUser, 'can') && ($authUser->can('employees.delete') || $authUser->can('employees.destroy')))
                    );
                    if ($canDelete && Route::has('hrms.employees.destroy')) {
                        $actionsHtml .= '<button type="button" class="dropdown-item text-danger btn-permanent-delete" data-id="' . $emp->id . '" data-name="' . e($name) . '" data-code="' . e($code) . '" data-action="' . route('hrms.employees.destroy', $emp->id) . '">
                            <i class="fas fa-trash-alt text-danger"></i> Permanent Delete
                        </button>';
                    }

                    $actionsHtml .= '</div></div>';

                    return [
                        's_no' => $start + $idx + 1,
                        'employee' => $employeeHtml,
                        'code' => $codeHtml,
                        'department' => '<span class="font-weight-bold" style="color: var(--orb-text);">' . e($department) . '</span>',
                        'designation' => '<span style="color: var(--orb-muted); font-weight: 600;">' . e($designation) . '</span>',
                        'status' => $statusHtml,
                        'approve' => $approveHtml,
                        'updated' => $updated,
                        'actions' => $actionsHtml,
                        // Raw fields for export & mobile render
                        'raw_id' => $emp->id,
                        'raw_name' => $name,
                        'raw_email' => $email,
                        'raw_code' => $code,
                        'raw_department' => $department,
                        'raw_designation' => $designation,
                        'raw_status' => $statusLabel,
                        'raw_status_class' => $statusClass,
                        'raw_updated' => $updated,
                    ];
                });

                return response()->json([
                    'draw' => intval($request->input('draw', 1)),
                    'recordsTotal' => $recordsTotal,
                    'recordsFiltered' => $recordsFiltered,
                    'data' => $data,
                ]);
            } catch (\Throwable $e) {
                return response()->json([
                    'draw' => intval($request->input('draw', 1)),
                    'recordsTotal' => 0,
                    'recordsFiltered' => 0,
                    'data' => [],
                    'error' => $e->getMessage(),
                ], 500);
            }
        }

        $allCounts = DB::table($this->employeeTable)
            ->leftJoin($this->profileTable, $this->profileTable . '.employee_id', '=', $this->employeeTable . '.id')
            ->where($this->employeeTable . '.employment_status', 'active')
            ->select(
                DB::raw('COUNT(DISTINCT ' . $this->employeeTable . '.id) as total'),
                DB::raw("SUM(CASE WHEN {$this->profileTable}.profile_status IS NULL OR {$this->profileTable}.profile_status = 'pending' THEN 1 ELSE 0 END) as pending"),
                DB::raw("SUM(CASE WHEN {$this->profileTable}.profile_status = 'submitted' THEN 1 ELSE 0 END) as submitted"),
                DB::raw("SUM(CASE WHEN {$this->profileTable}.profile_status = 'approved' THEN 1 ELSE 0 END) as approved"),
                DB::raw("SUM(CASE WHEN {$this->profileTable}.profile_status = 'rejected' THEN 1 ELSE 0 END) as rejected")
            )
            ->first();

        $departments = DB::table('departments')->orderBy('name')->get();

        return view('hrms.employee.profile.pending', [
            'total' => $allCounts->total ?? 0,
            'pending' => $allCounts->pending ?? 0,
            'submitted' => $allCounts->submitted ?? 0,
            'approved' => $allCounts->approved ?? 0,
            'rejected' => $allCounts->rejected ?? 0,
            'departments' => $departments,
        ]);
    }

    public function viewProfile($id)
    {
        $profile = $this->findEmployeeProfileRecord($id);

        abort_if(! $profile, 404);

        $documents = collect();

        if (Schema::hasTable('employee_documents_new')) {
            $query = DB::table('employee_documents_new')
                ->leftJoin('document_types', 'document_types.id', '=', 'employee_documents_new.document_type_id')
                ->where('employee_documents_new.employee_id', $id);

            if (Schema::hasColumn('employee_documents_new', 'is_active')) {
                $query->where('employee_documents_new.is_active', 1);
            }

            $allDocs = $query->select(
                'employee_documents_new.*',
                DB::raw("COALESCE(document_types.name, employee_documents_new.title, 'Document') as document_type_name"),
                'document_types.code as document_type_code'
            )
                ->orderByDesc('employee_documents_new.id')
                ->get();

            $documents = $allDocs->unique(function ($doc) {
                return $doc->document_type_id ?: ('title_' . Str::slug($doc->title ?? 'doc'));
            })->sortByDesc('is_required')->values();
        }

        return view('hrms.employee.profile.view', compact('profile', 'documents'));
    }

    public function editProfile($id)
    {
        $profile = $this->findEmployeeProfileRecord($id);

        abort_if(! $profile, 404);

        return view('hrms.employee.profile.edit', compact('profile'));
    }

    public function updateProfile(Request $request, $id)
    {
        $employeeData = DB::table($this->employeeTable)->where('id', $id)->first();
        abort_if(! $employeeData, 404);

        $request->validate([
            'date_of_birth' => ['required', 'date'],
            'gender' => ['required', Rule::in(['male', 'female', 'other'])],
            'address' => ['required', 'string'],
            'highest_qualification' => ['required', 'string'],
            'cgpa_percentage' => ['required', 'string'],
            'experience_type' => ['required', 'string', 'in:fresher,experienced'],
            'total_experience' => [$request->experience_type === 'fresher' ? 'nullable' : 'required', 'string'],
            'bank_account_no' => ['required', 'string'],
            'bank_account_type' => ['required', 'string'],
            'bank_holder_name' => ['required', 'string'],
            'ifsc_code' => ['required', 'string'],
            'bank_branch' => ['required', 'string'],
            'profile_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'resume_file' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
        ]);

        DB::beginTransaction();

        try {
            $oldProfile = DB::table($this->profileTable)->where('employee_id', $id)->first();

            $profileData = [
                'employee_id' => $id,
                'date_of_birth' => $request->date_of_birth,
                'gender' => $request->gender,
                'address' => $request->address,
                'highest_qualification' => $request->highest_qualification,
                'cgpa_percentage' => $request->cgpa_percentage,
                'experience_type' => $request->experience_type,
                'total_experience' => $request->experience_type === 'fresher' ? '0' : $request->total_experience,
                'bank_account_no' => $request->bank_account_no,
                'bank_account_type' => $request->bank_account_type,
                'bank_holder_name' => $request->bank_holder_name,
                'ifsc_code' => strtoupper($request->ifsc_code),
                'bank_branch' => $request->bank_branch,
                'profile_status' => 'submitted',
                'is_profile_completed' => 0,
                'approved_by_user_id' => null,
                'approved_at' => null,
                'updated_at' => now(),
            ];

            if (! $oldProfile) {
                $profileData['created_at'] = now();
            }

            $fileService = app(EmployeeFileS::class);

            if ($request->hasFile('profile_image')) {
                $profileData['profile_image'] = $fileService->upload(
                    $request->file('profile_image'),
                    $id,
                    $employeeData->employee_code,
                    'profile'
                );
            }

            if ($request->hasFile('resume_file')) {
                $profileData['resume_file'] = $fileService->upload(
                    $request->file('resume_file'),
                    $id,
                    $employeeData->employee_code,
                    'resume'
                );
            }

            DB::table($this->profileTable)->updateOrInsert(
                ['employee_id' => $id],
                $profileData
            );

            $this->logLifecycle(
                $id,
                'profile submitted',
                $oldProfile,
                ['profile_status' => 'submitted', 'is_profile_completed' => 0],
                'Profile submitted for HR approval'
            );

            if (($oldProfile->profile_status ?? null) !== 'submitted') {
                $deptName = DB::table('departments')->where('id', $employeeData->department_id)->value('name') ?: 'N/A';
                $empCode = $employeeData->employee_code ?? 'N/A';
                $empName = DB::table('users')->where('id', $employeeData->user_id)->value('name') ?: $empCode;
                $subDate = now()->toFormattedDateString();

                app(NotificationS::class)->notifyHrAndSuperAdmin(
                    'Employee Profile Submitted for Verification',
                    "Profile submitted for verification.\nEmployee: {$empName} ({$empCode})\nDepartment: {$deptName}\nDate: {$subDate}",
                    'profile_submitted',
                    'hrms.employees.profile.view',
                    ['employee' => $id],
                    [
                        'employee_id' => $id,
                        'user_id' => $employeeData->user_id,
                        'employee_code' => $employeeData->employee_code,
                        'redirect_type' => 'profile_view',
                        'notification_type' => 'profile_submitted',
                        'action_url' => route('hrms.employees.profile.view', ['employee' => $id]),
                        'route_name' => 'hrms.employees.profile.view',
                        'route_params' => ['employee' => $id],
                    ]
                );
            }

            DB::commit();

            return redirect()
                ->route('hrms.employees.pending_profiles')
                ->with('success', 'Profile updated successfully.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function approveProfile($employee)
    {
        $employeeData = DB::table($this->employeeTable)
            ->where('id', $employee)
            ->first();

        abort_if(! $employeeData, 404);

        DB::beginTransaction();

        try {
            $oldProfile = DB::table($this->profileTable)
                ->where('employee_id', $employee)
                ->first();


            DB::table($this->profileTable)->updateOrInsert(
                ['employee_id' => $employee],
                [
                    'profile_status' => 'approved',
                    'is_profile_completed' => 1,
                    'profile_completed_at' => now(),
                    'approved_by_user_id' => Auth::id(),
                    'approved_at' => now(),
                    'rejection_reason' => null,
                    'updated_at' => now(),
                ]
            );


            DB::table('employee_documents_new')
                ->where('employee_id', $employee)
                ->update([
                    'verification_status' => 'verified',
                    'verified_by_user_id' => Auth::id(),
                    'verified_at' => now(),
                    'rejection_reason' => null,
                    'updated_at' => now(),
                ]);


            $this->logLifecycle(
                $employee,
                'profile approved',
                $oldProfile,
                [
                    'profile_status' => 'approved',
                    'is_profile_completed' => 1,
                    'documents_status' => 'verified',
                ],
                'Profile and all uploaded documents approved by HR'
            );


            $employeeModel = EmployeeM::query()
                ->with('profile')
                ->find($employee);

            if (! $employeeModel) {
                throw new \RuntimeException(
                    "Employee #{$employee} could not be loaded after profile approval."
                );
            }


            $stage = $this->leaveAllocationService->stageFor($employeeModel);

            if ($stage === LeaveAllocationService::STAGE_PERMANENT) {
                $this->leaveAllocationService->generateSingle(
                    (int) $employeeModel->id,
                    (int) now()->year,
                    Auth::id()
                );
            } else {
                $this->leaveAllocationService->generateForEmployee(
                    $employeeModel,
                    (int) now()->year,
                    Auth::id()
                );
            }


            DB::commit();
            app(NotificationS::class)
                ->notifyEmployee(
                    'Profile Approved',
                    'Your profile has been approved. You can now Punch In/Out and mark attendance.',
                    'profile_approved',
                    'punch_in_out',
                    [],
                    [
                        'employee_id' => $employeeData->id,
                        'user_id' => $employeeData->user_id,
                        'redirect_type' => 'attendance',
                    ],
                    $employeeData->user_id
                );


            app(EmployeeProfileS::class)
                ->checkAndSendAllDocumentsVerifiedEmail((int) $employee);

            return redirect()
                ->route('hrms.employees.pending_profiles')
                ->with(
                    'success',
                    'Profile approved and all uploaded documents verified successfully.'
                );
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);
            return back()->with(
                'error',
                $e->getMessage()
            );
        }
    }

    public function rejectProfile(Request $request, $employee)
    {
        $employeeData = DB::table($this->employeeTable)->where('id', $employee)->first();
        abort_if(! $employeeData, 404);

        $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::beginTransaction();

        try {
            $oldProfile = DB::table($this->profileTable)->where('employee_id', $employee)->first();

            DB::table($this->profileTable)->updateOrInsert(
                ['employee_id' => $employee],
                [
                    'profile_status' => 'rejected',
                    'is_profile_completed' => 0,
                    'approved_by_user_id' => null,
                    'approved_at' => null,
                    'rejection_reason' => $request->rejection_reason ?: 'Profile rejected by HR',
                    'profile_completed_at' => null,
                    'updated_at' => now(),
                ]
            );

            $this->logLifecycle(
                $employee,
                'profile rejected',
                $oldProfile,
                [
                    'profile_status' => 'rejected',
                    'rejection_reason' => $request->rejection_reason ?: 'Profile rejected by HR',
                ],
                $request->rejection_reason ?: 'Profile rejected by HR'
            );

            app(NotificationS::class)->notifyEmployee(
                'Profile Rejected',
                'Your profile/documents were rejected. Please update and resubmit.',
                'profile_rejected',
                'profile_completion',
                [],
                [
                    'employee_id' => $employeeData->id,
                    'user_id' => $employeeData->user_id,
                    'rejection_reason' => $request->rejection_reason ?: 'Profile rejected by HR',
                ],
                $employeeData->user_id
            );

            DB::commit();

            return back()->with('success', 'Profile rejected successfully.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->with('error', $e->getMessage());
        }
    }

    public function completeProfile($employee)
    {
        return redirect()->route('hrms.employees.manage', $employee);
    }

    public function storeProfile(Request $request, $employee)
    {
        return $this->manageUpdate($request, $employee);
    }

    public function probationInternship()
    {
        $employees = DB::table($this->employeeTable)
            ->join('users', 'users.id', '=', $this->employeeTable . '.user_id')
            ->join($this->profileTable, $this->profileTable . '.employee_id', '=', $this->employeeTable . '.id')
            ->leftJoin('departments', 'departments.id', '=', $this->employeeTable . '.department_id')
            ->leftJoin('designations', 'designations.id', '=', $this->employeeTable . '.designation_id')
            ->where($this->profileTable . '.is_profile_completed', 1)
            ->where($this->profileTable . '.profile_status', 'approved')
            ->select(
                $this->employeeTable . '.id',
                $this->employeeTable . '.employee_code',
                'users.name',
                'departments.name as department_name',
                'designations.name as designation_name',
                $this->employeeTable . '.employment_type',
                $this->employeeTable . '.employee_stage',
                $this->employeeTable . '.joining_date',
                $this->employeeTable . '.probation_start_date',
                $this->employeeTable . '.probation_end_date',
                $this->employeeTable . '.probation_duration_type',
                $this->employeeTable . '.probation_duration_value',
                $this->employeeTable . '.probation_months',
                $this->employeeTable . '.confirmation_effective_date',
                $this->employeeTable . '.probation_status',
                $this->employeeTable . '.internship_start_date',
                $this->employeeTable . '.internship_end_date',
                $this->employeeTable . '.internship_extended_to',
                $this->employeeTable . '.internship_status',
                $this->employeeTable . '.is_paid_intern',
                $this->employeeTable . '.is_permanent',
                $this->employeeTable . '.permanent_at'
            )
            ->where($this->employeeTable . '.employment_status', 'active')
            ->where($this->employeeTable . '.is_active', 1)
            ->where(function ($q) {
                $q->where(function ($probation) {
                    $probation->where(function ($stage) {
                        $stage->where($this->employeeTable . '.employee_stage', 'probation')
                            ->orWhere(function ($legacy) {
                                $legacy->whereNull($this->employeeTable . '.employee_stage')
                                    ->where($this->employeeTable . '.employment_type', 'full_time');
                            });
                    })
                        ->where(function ($activeProbation) {
                            $activeProbation->whereNull($this->employeeTable . '.probation_status')
                                ->orWhereNotIn($this->employeeTable . '.probation_status', ['completed', 'confirmed']);
                        });
                })
                    ->orWhere(function ($internship) {
                        $internship->where(function ($stage) {
                            $stage->where($this->employeeTable . '.employee_stage', 'internship')
                                ->orWhere(function ($legacy) {
                                    $legacy->whereNull($this->employeeTable . '.employee_stage')
                                        ->where($this->employeeTable . '.employment_type', 'intern');
                                });
                        });
                    });
            })
            ->orderByDesc($this->employeeTable . '.id')
            ->get();

        $departments = DB::table('departments')->select('id', 'name')->orderBy('name')->get();

        return view('hrms.employee.probation_internship.index', compact('employees', 'departments'));
    }

    public function exitEmployees()
    {
        $latestExitSub = DB::table('employee_exit_processes')
            ->select('employee_id', DB::raw('MAX(id) as max_exit_id'))
            ->groupBy('employee_id');

        $employees = DB::table($this->employeeTable)
            ->join('users', 'users.id', '=', $this->employeeTable . '.user_id')
            ->leftJoin('departments', 'departments.id', '=', $this->employeeTable . '.department_id')
            ->leftJoin('designations', 'designations.id', '=', $this->employeeTable . '.designation_id')
            ->leftJoinSub($latestExitSub, 'latest_exit', function ($join) {
                $join->on('latest_exit.employee_id', '=', $this->employeeTable . '.id');
            })
            ->leftJoin('employee_exit_processes', 'employee_exit_processes.id', '=', 'latest_exit.max_exit_id')
            ->select(
                $this->employeeTable . '.id',
                $this->employeeTable . '.employee_code',
                'users.name',
                'users.email',
                'departments.name as department_name',
                'designations.name as designation_name',
                $this->employeeTable . '.employment_status',
                $this->employeeTable . '.joining_date',
                $this->employeeTable . '.internship_start_date',
                $this->employeeTable . '.employee_stage',
                $this->employeeTable . '.employment_type',
                $this->employeeTable . '.relieving_date',
                $this->employeeTable . '.is_active',
                'employee_exit_processes.id as exit_process_id',
                'employee_exit_processes.exit_type',
                'employee_exit_processes.status as exit_status',
                'employee_exit_processes.final_status',
                'employee_exit_processes.document_status',
                'employee_exit_processes.handover_status',
                'employee_exit_processes.asset_handover_status',
                'employee_exit_processes.fnf_status',
                'employee_exit_processes.last_working_day',
                $this->employeeTable . '.reporting_manager_employee_id'
            )
            ->where(function ($q) {
                $q->where(function ($sq) {
                    $sq->whereNotNull('employee_exit_processes.id')
                        ->whereNotIn('employee_exit_processes.status', ['cancelled', 'rejected', 'rolled_back']);
                })
                    ->orWhereIn($this->employeeTable . '.employment_status', ['terminated', 'absconded']);
            })
            ->orderByDesc($this->employeeTable . '.id')
            ->get();

        $exitProcessIds = $employees->pluck('exit_process_id')->filter()->unique()->values()->all();
        $employeeIds = $employees->pluck('id')->filter()->unique()->values()->all();


        $allClearances = DB::table('employee_exit_clearances')
            ->whereIn('exit_process_id', $exitProcessIds)
            ->get()
            ->groupBy('exit_process_id');


        $exitRecordsByEmpId = $employees->keyBy('id')->all();
        $allSummaries = $this->exitProcessService->getModuleSummaryBatch($employeeIds, $exitRecordsByEmpId);

        foreach ($employees as $emp) {
            if ($emp->exit_process_id) {
                $empClearances = $allClearances->get($emp->exit_process_id) ?? collect();


                if ($empClearances->isEmpty()) {
                    $this->exitProcessService->initializeClearances($emp->exit_process_id);
                    $empClearances = DB::table('employee_exit_clearances')
                        ->where('exit_process_id', $emp->exit_process_id)
                        ->get();
                }

                $emp->clearances = $empClearances->keyBy('department_key');
                $emp->module_summary = $allSummaries[$emp->id] ?? $this->exitProcessService->getModuleSummary($emp->id, $emp);
            } else {
                $emp->clearances = collect();
                $emp->module_summary = $allSummaries[$emp->id] ?? [];
            }
        }

        return view('hrms.employee.exit.index', compact('employees'));
    }

    public function reportingStructure(Request $request)
    {
        $employeeTable = $this->employeeTable;
        $profileTable = $this->profileTable;

        $query = DB::table($employeeTable)
            ->join('users', 'users.id', '=', $employeeTable . '.user_id')
            ->leftJoin('departments', 'departments.id', '=', $employeeTable . '.department_id')
            ->leftJoin('designations', 'designations.id', '=', $employeeTable . '.designation_id')
            ->leftJoin($profileTable, $profileTable . '.employee_id', '=', $employeeTable . '.id');

        $query->select(
            $employeeTable . '.id',
            $employeeTable . '.employee_code',
            $employeeTable . '.reporting_manager_employee_id',
            $employeeTable . '.employment_status',
            'users.name',
            'users.email',
            'departments.name as department_name',
            'designations.name as designation_name',
            $profileTable . '.profile_image'
        );

        if (Schema::hasColumn($employeeTable, 'is_active')) {
            $query->where($employeeTable . '.is_active', 1);
        }

        $query->where($employeeTable . '.employment_status', 'active');

        $query->where(function ($q) use ($profileTable) {
            $q->whereNull($profileTable . '.employee_id')
                ->orWhere($profileTable . '.profile_status', 'approved');
        });

        $employees = $query->get();

        $departments = $employees->pluck('department_name')->filter()->unique()->values();
        $designations = $employees->pluck('designation_name')->filter()->unique()->values();

        return view('hrms.employee.reporting_structure.index', compact('employees', 'departments', 'designations'));
    }

    public function markPermanent(Request $request, $employee)
    {
        $employeeData = DB::table($this->employeeTable)->where('id', $employee)->first();
        abort_if(! $employeeData, 404);

        $isProfileApproved = DB::table($this->profileTable)
            ->where('employee_id', $employee)
            ->where('is_profile_completed', 1)
            ->where('profile_status', 'approved')
            ->exists();

        if (! $isProfileApproved) {
            return back()->with('error', 'Cannot mark employee permanent until their profile is approved.');
        }

        $request->validate([
            'permanent_effective_date' => ['nullable', 'date'],
            'actual_salary' => ['nullable', 'numeric', 'min:0'],
            'salary_change_reason' => ['nullable', 'string', 'max:255'],
        ]);

        if ($request->filled('permanent_effective_date')) {
            $permanentEffectiveDate = Carbon::parse($request->permanent_effective_date, 'Asia/Kolkata')->toDateString();
        } elseif ($employeeData->probation_end_date) {
            $permanentEffectiveDate = Carbon::parse($employeeData->probation_end_date, 'Asia/Kolkata')->addDay()->toDateString();
        } else {
            $startDate = $employeeData->probation_start_date ?: $employeeData->joining_date;
            if ($startDate) {
                $durationType = $employeeData->probation_duration_type ?? 'months';
                $durationValue = (int) ($employeeData->probation_duration_value ?? $employeeData->probation_months ?? 3);
                $calc = app(EmployeeLifecycleService::class)->calculateProbationDates($startDate, $durationType, $durationValue);
                $permanentEffectiveDate = $calc['permanent_effective_date'];
            } else {
                $permanentEffectiveDate = Carbon::today('Asia/Kolkata')->addDay()->toDateString();
            }
        }

        $isFuture = Carbon::parse($permanentEffectiveDate, 'Asia/Kolkata')->gt(Carbon::today('Asia/Kolkata'));

        DB::beginTransaction();

        try {
            if ($isFuture) {
                // Future confirmation: Schedule it!
                $updateData = [
                    'probation_status' => 'scheduled_permanent',
                    'confirmation_effective_date' => $permanentEffectiveDate,
                    'permanent_scheduled_by_user_id' => Auth::id(),
                    'permanent_scheduled_at' => now(),
                    'updated_by' => Auth::id(),
                    'updated_at' => now(),
                ];

                DB::table($this->employeeTable)->where('id', $employee)->update($updateData);

                $empName = DB::table('users')->where('id', $employeeData->user_id)->value('name') ?: 'Employee';
                DB::afterCommit(function () use ($employeeData, $employee, $empName, $permanentEffectiveDate) {
                    $notifications = app(NotificationS::class);
                    $formattedDate = Carbon::parse($permanentEffectiveDate, 'Asia/Kolkata')->format('d M Y');
                    $notifications->notifyEmployee(
                        'Permanent Confirmation Scheduled',
                        'Your permanent confirmation has been scheduled from ' . $formattedDate . '.',
                        'permanent_scheduled',
                        null,
                        [],
                        ['employee_id' => $employee, 'target_date' => $permanentEffectiveDate],
                        $employeeData->user_id
                    );
                    $notifications->notifyHrAndSuperAdmin(
                        'Permanent Confirmation Scheduled',
                        'Permanent confirmation has been scheduled for ' . $empName . ' from ' . $formattedDate . '.',
                        'permanent_scheduled',
                        null,
                        [],
                        ['employee_id' => $employee, 'target_date' => $permanentEffectiveDate]
                    );
                });

                $this->logLifecycle(
                    $employee,
                    'scheduled permanent',
                    $employeeData,
                    $updateData,
                    'Employee scheduled for permanent status effective from ' . $permanentEffectiveDate
                );

                DB::commit();

                return redirect()
                    ->route('hrms.employees.probation_internship')
                    ->with('success', 'Permanent confirmation scheduled. Effective from ' . Carbon::parse($permanentEffectiveDate)->format('d M Y') . '.');
            } else {
                // Immediate confirmation: Activate now!
                $updateData = [
                    'probation_status' => 'completed',
                    'employee_stage' => 'permanent',
                    'confirmation_date' => $permanentEffectiveDate,
                    'confirmation_effective_date' => $permanentEffectiveDate,
                    'permanent_activated_at' => now(),
                    'updated_by' => Auth::id(),
                    'updated_at' => now(),
                ];

                if (Schema::hasColumn($this->employeeTable, 'is_permanent')) {
                    $updateData['is_permanent'] = 1;
                }

                if (Schema::hasColumn($this->employeeTable, 'permanent_at')) {
                    $updateData['permanent_at'] = $permanentEffectiveDate;
                }

                app(EmployeeLifecycleService::class)->activatePermanent(
                    EmployeeM::findOrFail((int) $employee),
                    $permanentEffectiveDate,
                    'manual',
                    Auth::id(),
                    $request->filled('actual_salary') ? (float) $request->actual_salary : null
                );

                // Notify HR/Super Admin & Employee
                $this->logLifecycle(
                    $employee,
                    'marked permanent',
                    $employeeData,
                    $updateData,
                    'Employee marked permanent immediately effective from ' . today()->toDateString()
                );

                DB::commit();

                return redirect()
                    ->route('hrms.employees.probation_internship')
                    ->with('success', 'Employee marked permanent successfully.');
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage());
        }
    }

    public function extendInternship(Request $request, $employee)
    {
        $employeeModel = EmployeeM::find((int) $employee);
        abort_if(! $employeeModel, 404);

        $request->validate([
            'internship_extended_to' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:255'],
            'actual_salary' => ['nullable', 'numeric', 'min:0'],
            'salary_change_reason' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $result = $this->lifecycleService->extendInternship(
                $employeeModel,
                $request->all(),
                (int) Auth::id()
            );

            return redirect()
                ->route('hrms.employees.probation_internship')
                ->with('success', $result['message'] ?? 'Internship extended successfully.');
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function completeInternship(Request $request, $employee)
    {
        $employeeModel = EmployeeM::find((int) $employee);
        abort_if(! $employeeModel, 404);

        $request->validate([
            'next_stage' => ['required', Rule::in(['completed', 'probation'])],
            'actual_salary' => ['nullable', 'numeric', 'min:0'],
            'salary_change_reason' => ['nullable', 'string', 'max:255'],
            'probation_duration_option' => ['nullable', 'string', Rule::in(['3_months', '6_months', 'custom'])],
            'custom_duration_value' => ['nullable', 'integer', 'min:1', 'max:365'],
            'custom_duration_unit' => ['nullable', 'string', Rule::in(['days', 'months'])],
        ]);

        try {
            $result = $this->lifecycleService->handleInternshipCompletion(
                $employeeModel,
                $request->all(),
                (int) Auth::id()
            );

            return redirect()
                ->route('hrms.employees.probation_internship')
                ->with('success', $result['message'] ?? 'Internship action completed successfully.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }
    public function markExit(InitiateExitRequest $request, $employee)
    {
        /** @var UserM|null $actor */
        $actor = Auth::user();
        abort_if(! $actor, 401);

        $isSuperAdmin = method_exists($actor, 'isSuperAdmin') && $actor->isSuperAdmin();
        $isHrAdmin = method_exists($actor, 'isHrAdmin') ? $actor->isHrAdmin() : (method_exists($actor, 'hasRole') && $actor->hasRole(['super_admin', 'admin', 'hr_admin', 'hr', 'human resources']));
        $isAdminOrHr = $isSuperAdmin || $isHrAdmin;

        try {
            $this->exitProcessService->initiate(
                (int) $employee,
                [
                    'exit_type' => $request->exit_type,
                    'resignation_date' => $request->resignation_date,
                    'termination_date' => $request->termination_date,
                    'last_working_day' => $request->last_working_day,
                    'notice_period_days' => $request->notice_period_days,
                    'reason' => $request->reason,
                    'remarks' => $request->remarks,
                    'notice_waived' => (bool) $request->boolean('notice_waived'),
                    'immediate_exit' => (bool) $request->boolean('immediate_exit'),
                    'buyout_recovery' => (bool) $request->boolean('buyout_recovery'),
                    'actor_is_super_admin' => $isAdminOrHr,
                    'immediate_disable_login' => (bool) $request->boolean('immediate_disable_login'),
                ],
                (int) Auth::id()
            );

            return redirect()
                ->route('hrms.employees.exit')
                ->with('success', 'Employee exit process initiated successfully.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function completeExit(Request $request, $employee)
    {
        $request->validate([
            'exit_process_id' => ['required', 'integer'],
            'waive_incomplete' => ['nullable', 'boolean'],
        ]);

        $this->exitProcessService->complete(
            (int) $request->exit_process_id,
            (int) Auth::id(),
            (bool) $request->boolean('waive_incomplete')
        );

        return back()->with('success', 'Exit completed successfully.');
    }

    public function cancelExit(Request $request, $employee)
    {
        $request->validate([
            'exit_process_id' => ['required', 'integer'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->exitProcessService->cancel(
            (int) $request->exit_process_id,
            (int) Auth::id(),
            $request->remarks
        );

        return back()->with('success', 'Exit process cancelled.');
    }

    public function updateClearanceDept(Request $request, $employee)
    {
        $request->validate([
            'exit_process_id' => ['required', 'integer'],
            'department_key' => ['required', 'string'],
            'status' => ['required', 'in:pending,approved,rejected'],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'checklist' => ['nullable', 'array'],
        ]);

        /** @var UserM|null $actor */
        $actor = Auth::user();
        abort_if(! $actor, 401);

        $dept = $request->department_key;

        // Check Permissions
        $isSuperAdmin = method_exists($actor, 'isSuperAdmin') && $actor->isSuperAdmin();
        $isHrAdmin = method_exists($actor, 'isHrAdmin') ? $actor->isHrAdmin() : (method_exists($actor, 'hasRole') && $actor->hasRole(['super_admin', 'admin', 'hr_admin', 'hr', 'human resources']));
        $hasExitPerm = method_exists($actor, 'hasPermission') && ($actor->hasPermission('employee_exit.update') || $actor->hasPermission('employees.update'));

        $canApprove = false;
        if ($isSuperAdmin || $isHrAdmin || $hasExitPerm) {
            $canApprove = true;
        } else {
            // Check dynamic reporting manager authorization
            if ($dept === 'manager') {
                $empRecord = DB::table('employees_new')->where('id', $employee)->first();
                if ($empRecord && $actor->employee && $empRecord->reporting_manager_employee_id == $actor->employee->id) {
                    $canApprove = true;
                }
            }

            // Check department-specific permissions
            if (!$canApprove) {
                $permissionMap = [
                    'hr' => 'employee_exit.clearance.hr',
                    'manager' => 'employee_exit.clearance.manager',
                    'it' => 'employee_exit.clearance.it',
                    'admin' => 'employee_exit.clearance.admin',
                    'finance' => 'employee_exit.clearance.finance',
                    'asset' => 'employee_exit.clearance.asset',
                    'security' => 'employee_exit.clearance.security',
                    'accounts' => 'employee_exit.clearance.accounts',
                ];

                if (isset($permissionMap[$dept]) && method_exists($actor, 'hasPermission') && $actor->hasPermission($permissionMap[$dept])) {
                    $canApprove = true;
                }
            }

            // Fallback: check matching department by name
            if (!$canApprove && $actor->employee && !empty($actor->employee->department_id)) {
                $userDeptName = DB::table('departments')->where('id', $actor->employee->department_id)->value('name');
                if ($userDeptName) {
                    $userDeptNameLower = strtolower($userDeptName);
                    if ($dept === 'it' && (str_contains($userDeptNameLower, 'it') || str_contains($userDeptNameLower, 'infrastructure') || str_contains($userDeptNameLower, 'devops'))) {
                        $canApprove = true;
                    } elseif ($dept === 'finance' && (str_contains($userDeptNameLower, 'finance') || str_contains($userDeptNameLower, 'account'))) {
                        $canApprove = true;
                    } elseif ($dept === 'accounts' && (str_contains($userDeptNameLower, 'finance') || str_contains($userDeptNameLower, 'account'))) {
                        $canApprove = true;
                    }
                }
            }
        }

        abort_if(! $canApprove, 403, 'You do not have permission to approve/reject clearance for this department.');

        // Reformat checklist to standard array of items
        $checklistItems = null;
        if ($request->has('checklist')) {
            $checklistItems = [];
            foreach ($request->input('checklist') as $itemText => $completedVal) {
                $checklistItems[] = [
                    'item' => $itemText,
                    'completed' => (bool)$completedVal,
                ];
            }
        }

        $updatedProcess = $this->exitProcessService->updateDepartmentClearance(
            (int) $request->exit_process_id,
            $dept,
            $request->status,
            $request->remarks,
            $checklistItems,
            (int) Auth::id()
        );

        if ($request->ajax() || $request->expectsJson() || $request->wantsJson()) {
            $clearanceRecord = DB::table('employee_exit_clearances')
                ->where('exit_process_id', $request->exit_process_id)
                ->where('department_key', $dept)
                ->first();

            $approvedByName = null;
            if ($clearanceRecord && $clearanceRecord->approved_by_user_id) {
                $approvedByName = DB::table('users')->where('id', $clearanceRecord->approved_by_user_id)->value('name');
            }

            $mandatoryKeys = ['hr', 'manager', 'it', 'admin', 'finance', 'asset'];
            $allMandatoryApproved = !DB::table('employee_exit_clearances')
                ->where('exit_process_id', $request->exit_process_id)
                ->whereIn('department_key', $mandatoryKeys)
                ->where('status', '!=', 'approved')
                ->exists();

            return response()->json([
                'success' => true,
                'message' => 'Clearance updated for ' . strtoupper($dept) . '.',
                'status' => $request->status,
                'status_label' => ucfirst($request->status),
                'approved_by' => $approvedByName,
                'approved_at' => $clearanceRecord && $clearanceRecord->approved_at ? Carbon::parse($clearanceRecord->approved_at)->format('d M Y, h:i A') : null,
                'process' => $updatedProcess,
                'all_mandatory_approved' => $allMandatoryApproved,
            ]);
        }

        return back()->with('success', 'Clearance status updated for ' . strtoupper($dept) . '.');
    }

    public function refreshExitClearance(Request $request, $employee)
    {
        $request->validate([
            'exit_process_id' => ['required', 'integer'],
        ]);

        /** @var UserM|null $actor */
        $actor = Auth::user();
        abort_if(! $actor, 401);

        $isSuperAdmin = method_exists($actor, 'isSuperAdmin') && $actor->isSuperAdmin();
        $isHrAdmin = method_exists($actor, 'isHrAdmin') ? $actor->isHrAdmin() : (method_exists($actor, 'hasRole') && $actor->hasRole(['super_admin', 'admin', 'hr_admin', 'hr', 'human resources']));

        abort_if(! ($isSuperAdmin || $isHrAdmin), 403, 'Only HR or Super Admin can refresh exit clearance items.');

        $this->exitProcessService->initializeClearances(
            (int) $request->exit_process_id
        );

        return back()->with('success', 'Exit clearance items refreshed with latest missing records.');
    }

    public function updateExitClearance(Request $request, $employee)
    {
        $request->validate([
            'exit_process_id' => ['required', 'integer'],
            'exit_type' => ['nullable', 'string'],
            'asset_status' => ['nullable', 'string'],
            'fnf_status' => ['nullable', 'string'],
            'document_status' => ['nullable', 'string'],
            'handover_status' => ['nullable', 'string'],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'clearance_items' => ['nullable', 'array'],
        ]);

        /** @var UserM|null $actor */
        $actor = Auth::user();
        abort_if(! $actor, 401);

        $isSuperAdmin = method_exists($actor, 'isSuperAdmin') && $actor->isSuperAdmin();
        $isHrAdmin = method_exists($actor, 'isHrAdmin') ? $actor->isHrAdmin() : (method_exists($actor, 'hasRole') && $actor->hasRole(['super_admin', 'admin', 'hr_admin', 'hr', 'human resources']));
        $hasExitPerm = method_exists($actor, 'hasPermission') && ($actor->hasPermission('employee_exit.update') || $actor->hasPermission('employees.update'));

        abort_if(! ($isSuperAdmin || $isHrAdmin || $hasExitPerm), 403, 'Only HR or Super Admin can update clearance items.');

        $payload = $request->except(['_token', 'exit_process_id']);
        if ($request->has('clearance_items') && is_array($request->clearance_items)) {
            $payload = array_merge($payload, $request->clearance_items);
        }

        $updatedProcess = $this->exitProcessService->updateClearance(
            (int) $request->exit_process_id,
            $payload,
            (int) Auth::id()
        );

        if ($request->ajax() || $request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Exit clearance updated successfully.',
                'process' => $updatedProcess,
            ]);
        }

        return back()->with('success', 'Exit clearance updated.');
    }

    public function refreshExit(Request $request, $employee)
    {
        $request->validate([
            'exit_process_id' => ['required', 'integer'],
        ]);

        $this->exitProcessService->refreshStatus((int) $request->exit_process_id);

        return back()->with('success', 'Exit checklist refreshed.');
    }

    public function destroy(Request $request, $employee)
    {
        $actor = Auth::user();
        abort_if(! $actor, 401);

        $mode = strtolower((string) $request->input('delete_mode', ''));
        abort_if($mode !== 'permanent', 422, 'Invalid delete mode. Use Exit Process for separation.');

        try {
            $employeeData = DB::table($this->employeeTable)->where('id', $employee)->first();
            abort_if(! $employeeData, 404);

            abort_if((int) ($employeeData->user_id ?? 0) === (int) $actor->id, 403, 'Self-delete is not allowed.');

            $isSuperAdmin = method_exists($actor, 'isSuperAdmin') && $actor->isSuperAdmin();
            $canDelete = $isSuperAdmin
                || (method_exists($actor, 'isHrAdmin') && $actor->isHrAdmin())
                || (method_exists($actor, 'can') && ($actor->can('employees.delete') || $actor->can('employees.destroy')));
            abort_if(! $canDelete, 403, 'Unauthorized. Only Super Admin or HR Admin can permanently delete employee.');

            $confirmation = (string) $request->input('confirm_text', '');
            abort_if(trim($confirmation) !== 'DELETE EMPLOYEE', 422, 'Typed confirmation mismatch.');

            $impact = $this->permanentDeleteService->impactReport((int) $employee);
            if ($request->boolean('impact_only')) {
                return back()->with('success', 'Impact report generated.')->with('delete_impact_report', $impact);
            }

            $result = $this->permanentDeleteService->permanentDelete(
                (int) $employee,
                (int) $actor->id,
                (bool) $request->boolean('force_locked_records')
            );

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Employee permanently deleted successfully.',
                    'delete_result' => $result,
                ]);
            }

            return back()
                ->with('success', 'Employee permanently deleted successfully.')
                ->with('delete_result', $result);
        } catch (\Throwable $e) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }
            return back()->with('error', $e->getMessage());
        }
    }

    private function salaryEffectiveDate(array $lifecyclePayload): string
    {
        return $lifecyclePayload['joining_date']
            ?: ($lifecyclePayload['internship_start_date'] ?: now()->toDateString());
    }

    private function salaryHistoryReason(array $lifecyclePayload, ?string $submittedReason, string $defaultReason): string
    {
        $reason = trim((string) $submittedReason);

        if ($reason !== '') {
            return $reason;
        }

        if (($lifecyclePayload['employee_stage'] ?? null) === 'internship') {
            return (int) ($lifecyclePayload['is_paid_intern'] ?? 0) === 0
                ? 'Unpaid internship'
                : 'Internship stipend';
        }

        return $defaultReason;
    }

    private function findEmployeeProfileRecord($employee)
    {
        $phoneSelect = Schema::hasColumn('users', 'phone')
            ? 'users.phone'
            : DB::raw('NULL as phone');

        $roleNameExpression = Schema::hasColumn('roles', 'name')
            ? 'roles.name'
            : (Schema::hasColumn('roles', 'title') ? 'roles.title' : DB::raw("CONCAT('Role ', roles.id)"));

        return DB::table($this->employeeTable)
            ->join('users', 'users.id', '=', $this->employeeTable . '.user_id')
            ->leftJoin('departments', 'departments.id', '=', $this->employeeTable . '.department_id')
            ->leftJoin('designations', 'designations.id', '=', $this->employeeTable . '.designation_id')
            ->leftJoin('roles', 'roles.id', '=', $this->employeeTable . '.system_role_id')
            ->leftJoin($this->employeeTable . ' as manager', 'manager.id', '=', $this->employeeTable . '.reporting_manager_employee_id')
            ->leftJoin('users as manager_user', 'manager_user.id', '=', 'manager.user_id')
            ->leftJoin($this->profileTable, $this->profileTable . '.employee_id', '=', $this->employeeTable . '.id')
            ->where($this->employeeTable . '.id', $employee)
            ->select(
                $this->employeeTable . '.*',
                $this->employeeTable . '.id as employee_id',
                'users.name',
                'users.email',
                $phoneSelect,
                'departments.name as department_name',
                'designations.name as designation_name',
                DB::raw($roleNameExpression . ' as role_name'),
                'manager_user.name as manager_name',
                'manager.employee_code as manager_code',
                $this->profileTable . '.date_of_birth',
                $this->profileTable . '.gender',
                $this->profileTable . '.address',
                $this->profileTable . '.highest_qualification',
                $this->profileTable . '.cgpa_percentage',
                $this->profileTable . '.total_experience',
                DB::raw(
                    Schema::hasColumn($this->employeeTable, 'experience_type')
                        ? "COALESCE(" . $this->profileTable . ".experience_type, " . $this->employeeTable . ".experience_type, 'experienced') as experience_type"
                        : "COALESCE(" . $this->profileTable . ".experience_type, 'experienced') as experience_type"
                ),
                $this->profileTable . '.emergency_contact_number',
                $this->profileTable . '.bank_account_no',
                $this->profileTable . '.bank_account_type',
                $this->profileTable . '.bank_holder_name',
                $this->profileTable . '.ifsc_code',
                $this->profileTable . '.bank_branch',
                $this->profileTable . '.profile_image',
                $this->profileTable . '.resume_file',
                $this->profileTable . '.profile_status',
                $this->profileTable . '.is_profile_completed',
                $this->profileTable . '.profile_completed_at',
                $this->profileTable . '.approved_by_user_id',
                $this->profileTable . '.approved_at',
                $this->profileTable . '.rejection_reason'
            )
            ->first();
    }

    public function logLifecycle($employeeId, string $action, $before = null, $after = null, ?string $reason = null): void
    {
        try {
            DB::table('employee_lifecycle_logs')->insert([
                'employee_id' => $employeeId,
                'action' => $action,
                'before_state' => $before ? json_encode($before) : null,
                'after_state' => $after ? json_encode($after) : null,
                'reason' => $reason,
                'performed_by_user_id' => Auth::id(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Log lifecycle error silently
        }
    }

    public function getDesignationsByDepartment($department)
    {
        $query = DB::table('designations')
            ->where('department_id', $department)
            ->select('id', 'name');

        if (Schema::hasColumn('designations', 'is_active')) {
            $query->where('is_active', 1);
        }

        return response()->json($query->orderBy('name')->get());
    }




    public function inlineUpdateProfile(Request $request, $employee)
    {
        $employeeData = DB::table($this->employeeTable)->where('id', $employee)->first();
        abort_if(! $employeeData, 404);

        $request->validate([
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', Rule::in(['male', 'female', 'other'])],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string'],

            'highest_qualification' => ['nullable', 'string', 'max:255'],
            'cgpa_percentage' => ['nullable', 'string', 'max:50'],
            'experience_type' => ['nullable', 'string', 'in:fresher,experienced'],
            'total_experience' => ['nullable', 'string', 'max:50'],
            'resume_file' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],

            'bank_account_no' => ['nullable', 'string', 'max:50'],
            'bank_account_type' => ['nullable', 'string', 'max:50'],
            'bank_holder_name' => ['nullable', 'string', 'max:255'],
            'ifsc_code' => ['nullable', 'string', 'max:30'],
            'bank_branch' => ['nullable', 'string', 'max:255'],
        ]);

        DB::beginTransaction();

        try {
            if (Schema::hasColumn('users', 'phone')) {
                DB::table('users')->where('id', $employeeData->user_id)->update([
                    'phone' => $request->phone,
                    'updated_at' => now(),
                ]);
            }

            $oldProfile = DB::table($this->profileTable)->where('employee_id', $employee)->first();

            $updatePayload = [
                'updated_at' => now(),
            ];

            $fieldsToSync = [
                'date_of_birth',
                'gender',
                'address',
                'highest_qualification',
                'cgpa_percentage',
                'experience_type',
                'total_experience',
                'bank_account_no',
                'bank_account_type',
                'bank_holder_name',
                'ifsc_code',
                'bank_branch'
            ];

            foreach ($fieldsToSync as $field) {
                if ($request->has($field) && $request->input($field) !== null) {
                    $val = $request->input($field);
                    if ($field === 'ifsc_code' && is_string($val)) {
                        $val = strtoupper($val);
                    }
                    $updatePayload[$field] = $val;
                }
            }

            if ($request->experience_type === 'fresher') {
                $updatePayload['total_experience'] = '0';
            }

            if ($request->hasFile('resume_file')) {
                $fileService = app(EmployeeFileS::class);
                $updatePayload['resume_file'] = $fileService->upload(
                    $request->file('resume_file'),
                    $employeeData->id,
                    $employeeData->employee_code ?? 'EMP-' . $employeeData->id,
                    'resume'
                );
            }

            if ($oldProfile) {
                DB::table($this->profileTable)->where('employee_id', $employee)->update($updatePayload);
            } else {
                $updatePayload['employee_id'] = $employee;
                $updatePayload['created_at'] = now();
                DB::table($this->profileTable)->insert($updatePayload);
            }

            DB::commit();

            return redirect()
                ->route('hrms.employees.profile.view', $employee)
                ->with('success', 'Profile details updated successfully.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->withInput()->with('error', $e->getMessage());
        }
    }






    public function verifyDocument($document)
    {
        $doc = DB::table('employee_documents_new')->where('id', $document)->first();
        abort_if(! $doc, 404);

        DB::table('employee_documents_new')
            ->where('id', $document)
            ->update([
                'verification_status' => 'verified',
                'verified_by_user_id' => Auth::id(),
                'verified_at' => now(),
                'rejection_reason' => null,
                'updated_at' => now(),
            ]);

        return back()->with('success', 'Document verified successfully.');
    }

    public function rejectDocument(Request $request, $document)
    {
        $doc = DB::table('employee_documents_new')->where('id', $document)->first();
        abort_if(! $doc, 404);

        $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::table('employee_documents_new')
            ->where('id', $document)
            ->update([
                'verification_status' => 'rejected',
                'verified_by_user_id' => null,
                'verified_at' => null,
                'rejection_reason' => $request->rejection_reason ?: 'Document rejected by HR',
                'updated_at' => now(),
            ]);

        return back()->with('success', 'Document rejected successfully.');
    }

    private function getOrCreatePolicyForRule(string $policyName, string $shiftCode): ?int
    {
        $policy = DB::table('attendance_policy_rules')->where('policy_name', $policyName)->first();
        if ($policy) {
            // Ensure timings are correct/synchronized with shift if they are mismatched
            $shift = DB::table('attendance_times')->where('code', $shiftCode)->first();
            if ($shift) {
                $updates = [];
                foreach (['shift_start_time', 'shift_end_time', 'required_work_minutes', 'half_day_min_minutes', 'absent_below_minutes', 'lunch_break_minutes'] as $field) {
                    if (Schema::hasColumn('attendance_policy_rules', $field) && isset($shift->{$field}) && (!isset($policy->{$field}) || $policy->{$field} != $shift->{$field})) {
                        $updates[$field] = $shift->{$field};
                    }
                }
                if (!empty($updates)) {
                    DB::table('attendance_policy_rules')->where('id', $policy->id)->update($updates);
                }
            }
            return $policy->id;
        }

        // Try with "Attendance Policy" suffix if not found and not already suffix
        if (!str_contains($policyName, 'Attendance Policy')) {
            $altName = str_replace(' Policy', ' Attendance Policy', $policyName);
            $policy = DB::table('attendance_policy_rules')->where('policy_name', $altName)->first();
            if ($policy) {
                return $policy->id;
            }
        }

        // If still not found, check the shift and create a corresponding policy rule dynamically
        $shift = DB::table('attendance_times')->where('code', $shiftCode)->first();
        if ($shift) {
            $policyData = [
                'policy_name' => $policyName,
                'punch_allowed_from' => $shift->punch_allowed_from ?? '09:00:00',
                'shift_start_time' => $shift->shift_start_time ?? '10:00:00',
                'late_after_time' => $shift->late_after_time ?? '11:05:00',
                'warning_after_time' => $shift->warning_after_time ?? '11:06:00',
                'block_after_time' => $shift->block_after_time ?? '11:15:00',
                'shift_end_time' => $shift->shift_end_time ?? '19:00:00',
                'required_work_minutes' => $shift->required_work_minutes ?? 480,
                'half_day_min_minutes' => $shift->half_day_min_minutes ?? 270,
                'absent_below_minutes' => $shift->absent_below_minutes ?? 270,
                'lunch_break_minutes' => $shift->lunch_break_minutes ?? 60,
                'allowed_missed_punches' => 2,
                'combined_violation_limit' => 3,
                'late_violation_limit' => 3,
                'early_violation_limit' => 3,
                'auto_block_enabled' => 1,
                'auto_absent_enabled' => 1,
                'is_active' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            // Filter fields to match columns in database
            $policyData = collect($policyData)->filter(fn($value, $column) => Schema::hasColumn('attendance_policy_rules', $column))->all();
            return DB::table('attendance_policy_rules')->insertGetId($policyData);
        }

        return null;
    }

    private function resolveShiftAndPolicyBySchedule(?string $schedule, string $workMode, string $employmentType): array
    {
        $shiftCode = 'general_shift';
        $policyName = 'Default Attendance Policy';

        $config = config('hrms.work_schedule_shifts');

        // Normalize legacy schedule keys to the new format
        $scheduleKey = $schedule;
        if ($scheduleKey === 'full_day') {
            $scheduleKey = 'general';
        } elseif ($scheduleKey === 'part_day') {
            $scheduleKey = 'part_time';
        } elseif ($scheduleKey === 'hourly') {
            $scheduleKey = 'half_day';
        } elseif ($scheduleKey === 'shift_based' || $scheduleKey === 'shift_based_morning') {
            $scheduleKey = 'half_day_morning';
        } elseif ($scheduleKey === 'shift_based_evening') {
            $scheduleKey = 'half_day_evening';
        }

        // Determine schedule key based on input or defaults
        if (empty($scheduleKey)) {
            if ($workMode === 'wfh') {
                $scheduleKey = 'wfh';
            } elseif ($employmentType === 'part_time') {
                $scheduleKey = 'part_time';
            } else {
                $scheduleKey = 'general';
            }
        }

        if ($config && isset($config[$scheduleKey])) {
            $shiftCode = $config[$scheduleKey]['shift_code'];
            $policyName = $config[$scheduleKey]['policy_name'];
        } else {
            // Fallback mappings if config is not available
            if ($scheduleKey === 'flexible_part_time') {
                $shiftCode = 'flexible_part_time';
                $policyName = 'Flexible Part Time Policy';
            } elseif ($scheduleKey === 'dynamic_hours') {
                $shiftCode = 'dynamic_hours';
                $policyName = 'Dynamic Hours Policy';
            } elseif ($scheduleKey === 'general_shift' || $scheduleKey === 'general' || $scheduleKey === 'full_day') {
                $shiftCode = 'general_shift';
                $policyName = 'General Shift Policy';
            } elseif ($scheduleKey === 'wfh_shift' || $scheduleKey === 'wfh' || ($workMode === 'wfh' && empty($scheduleKey))) {
                $shiftCode = 'wfh_shift';
                $policyName = 'WFH Attendance Policy';
            } elseif ($scheduleKey === 'part_time_shift' || $scheduleKey === 'part_time' || $scheduleKey === 'part_day') {
                $shiftCode = 'part_time_shift';
                $policyName = 'Part Time Attendance Policy';
            } elseif ($scheduleKey === 'half_day_shift' || $scheduleKey === 'half_day' || $scheduleKey === 'hourly') {
                $shiftCode = 'half_day_shift';
                $policyName = 'Half Day Attendance Policy';
            } elseif ($scheduleKey === 'half_day_morning') {
                $shiftCode = 'half_day_morning';
                $policyName = 'Half Day Morning Policy';
            } elseif ($scheduleKey === 'half_day_evening') {
                $shiftCode = 'half_day_evening';
                $policyName = 'Half Day Evening Policy';
            } elseif ($scheduleKey === 'part_time_morning') {
                $shiftCode = 'part_time_morning';
                $policyName = 'Part Time Morning Policy';
            } elseif ($scheduleKey === 'part_time_evening') {
                $shiftCode = 'part_time_evening';
                $policyName = 'Part Time Evening Policy';
            } else {
                $shiftCode = $scheduleKey;
                $policyName = ucwords(str_replace('_', ' ', $scheduleKey)) . ' Policy';
            }
        }

        $shift = DB::table('attendance_times')->where('code', $shiftCode)->first();
        if (!$shift) {
            $shift = DB::table('attendance_times')->where('name', 'like', '%' . str_replace('_', ' ', $shiftCode) . '%')->first();
        }

        $policyId = null;
        if ($shift) {
            $policyId = $this->getOrCreatePolicyForRule($policyName, $shift->code);
        }

        return [$shift, $policyId];
    }

    private function mapScheduleTypeForDb(?string $schedule): ?string
    {
        if ($schedule === 'flexible_part_time') {
            return 'flexible_part_time';
        }
        if ($schedule === 'shift_based_morning' || $schedule === 'shift_based_evening' || $schedule === 'half_day_morning' || $schedule === 'half_day_evening') {
            return 'shift_based';
        }
        if ($schedule === 'part_time') {
            return 'part_day';
        }
        if ($schedule === 'half_day') {
            return 'hourly';
        }
        if ($schedule === 'general') {
            return 'full_day';
        }
        return $schedule;
    }

    private function adjustWorkScheduleTypeForView(&$employeeData): void
    {
        if (!$employeeData) {
            return;
        }

        $today = Carbon::now('Asia/Kolkata')->toDateString();
        $activeShiftTiming = DB::table('employee_shift_timings')
            ->leftJoin('attendance_times', 'attendance_times.id', '=', 'employee_shift_timings.attendance_time_id')
            ->where('employee_shift_timings.employee_id', $employeeData->id)
            ->where('employee_shift_timings.is_active', 1)
            ->where(function ($q) use ($today) {
                $q->whereNull('employee_shift_timings.effective_from')
                    ->orWhereDate('employee_shift_timings.effective_from', '<=', $today);
            })
            ->where(function ($q) use ($today) {
                $q->whereNull('employee_shift_timings.effective_to')
                    ->orWhereDate('employee_shift_timings.effective_to', '>=', $today);
            })
            ->select('employee_shift_timings.*', 'attendance_times.shift_type as template_shift_type', 'attendance_times.code as template_code')
            ->orderByDesc('employee_shift_timings.effective_from')
            ->orderByDesc('employee_shift_timings.id')
            ->first();

        if ($activeShiftTiming) {
            $shiftType = strtolower((string) ($activeShiftTiming->shift_type ?? $activeShiftTiming->template_shift_type ?? $activeShiftTiming->template_code ?? ''));
            $templateCode = strtolower((string) ($activeShiftTiming->template_code ?? ''));

            if ($shiftType === 'dynamic_hours' || $templateCode === 'dynamic_hours') {
                $employeeData->work_schedule_type = 'dynamic_hours';
                return;
            } elseif ($shiftType === 'flexible_part_time' || stripos($templateCode, 'flexible') !== false) {
                $employeeData->work_schedule_type = 'flexible_part_time';
                return;
            } elseif ($templateCode === 'wfh_shift') {
                $employeeData->work_schedule_type = 'wfh';
                return;
            } elseif ($templateCode === 'part_time_shift') {
                $employeeData->work_schedule_type = 'part_time';
                return;
            } elseif ($templateCode === 'half_day_shift') {
                $employeeData->work_schedule_type = 'half_day';
                return;
            } elseif ($templateCode === 'half_day_morning') {
                $employeeData->work_schedule_type = 'half_day_morning';
                return;
            } elseif ($templateCode === 'half_day_evening') {
                $employeeData->work_schedule_type = 'half_day_evening';
                return;
            } else {
                $employeeData->work_schedule_type = 'general';
                return;
            }
        }

        $activePolicy = DB::table('employee_policy_assignments')
            ->join('attendance_policy_rules', 'attendance_policy_rules.id', '=', 'employee_policy_assignments.policy_id')
            ->where('employee_policy_assignments.employee_id', $employeeData->id)
            ->where('employee_policy_assignments.policy_type', 'attendance')
            ->where('employee_policy_assignments.is_active', 1)
            ->orderByDesc('employee_policy_assignments.effective_from')
            ->orderByDesc('employee_policy_assignments.id')
            ->first();

        if ($activePolicy) {
            $policyName = $activePolicy->policy_name;
            if (str_contains($policyName, 'Flexible')) {
                $employeeData->work_schedule_type = 'flexible_part_time';
            } elseif (str_contains($policyName, 'Morning')) {
                $employeeData->work_schedule_type = 'half_day_morning';
            } elseif (str_contains($policyName, 'Evening')) {
                $employeeData->work_schedule_type = 'half_day_evening';
            } elseif (str_contains($policyName, 'Part Time')) {
                $employeeData->work_schedule_type = 'part_time';
            } elseif (str_contains($policyName, 'Half Day')) {
                $employeeData->work_schedule_type = 'half_day';
            } elseif (str_contains($policyName, 'WFH')) {
                $employeeData->work_schedule_type = 'wfh';
            } elseif (str_contains($policyName, 'Default') || str_contains($policyName, 'General')) {
                $employeeData->work_schedule_type = 'general';
            }
        } else {
            // Fallback from db columns if no assignment exists
            if ($employeeData->work_schedule_type === 'full_day') {
                $employeeData->work_schedule_type = 'general';
            } elseif ($employeeData->work_schedule_type === 'part_day') {
                $employeeData->work_schedule_type = 'part_time';
            } elseif ($employeeData->work_schedule_type === 'hourly') {
                $employeeData->work_schedule_type = 'half_day';
            } elseif ($employeeData->work_schedule_type === 'shift_based') {
                $employeeData->work_schedule_type = 'half_day_morning';
            }
        }
    }
}
