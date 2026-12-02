<?php

namespace App\Http\Controllers\Web\AccessControl;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\AccessControl\StoreAdminUserRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use App\Services\AccessControl\SidebarS;

class AdminUserC extends Controller
{
    private const ADMIN_ROLE_SLUGS = [
        'super_admin',
        'admin',
        'hr_admin',
        'finance_admin',
        'project_admin',
        'operations_admin',
        'custom_admin',
    ];

    public function index(Request $request)
    {
        $adminRoleIds = $this->adminRoleIds();
        $select = [
            'users.id',
            'users.name',
            'users.email',
            'users.is_active',
            'users.system_role_id',
            'primary_roles.name as primary_role_name',
            'primary_roles.slug as primary_role_slug',
        ];

        $select[] = Schema::hasColumn('users', 'is_web_access')
            ? 'users.is_web_access'
            : DB::raw('0 as is_web_access');

        $select[] = Schema::hasColumn('users', 'is_app_access')
            ? 'users.is_app_access'
            : DB::raw('0 as is_app_access');

        $query = DB::table('users')
            ->leftJoin('roles as primary_roles', 'primary_roles.id', '=', 'users.system_role_id')
            ->select($select)
            ->where(function ($q) use ($adminRoleIds) {
                if (Schema::hasColumn('users', 'is_web_access')) {
                    $q->where('users.is_web_access', 1);
                }

                if (! empty($adminRoleIds)) {
                    $q->orWhereIn('users.system_role_id', $adminRoleIds);

                    if (Schema::hasTable('user_roles')) {
                        $q->orWhereExists(function ($subQuery) use ($adminRoleIds) {
                            $subQuery->select(DB::raw(1))
                                ->from('user_roles')
                                ->whereColumn('user_roles.user_id', 'users.id')
                                ->whereIn('user_roles.role_id', $adminRoleIds);
                        });
                    }
                }
            });

        if ($request->filled('name')) {
            $name = trim((string) $request->input('name'));
            $query->where('users.name', 'like', "%{$name}%");
        }

        if ($request->filled('email')) {
            $email = trim((string) $request->input('email'));
            $query->where('users.email', 'like', "%{$email}%");
        }

        if ($request->filled('role_id')) {
            $roleId = (int) $request->input('role_id');
            $query->where(function ($q) use ($roleId) {
                $q->where('users.system_role_id', $roleId);
                if (Schema::hasTable('user_roles')) {
                    $q->orWhereExists(function ($subQuery) use ($roleId) {
                        $subQuery->select(DB::raw(1))
                            ->from('user_roles')
                            ->whereColumn('user_roles.user_id', 'users.id')
                            ->where('user_roles.role_id', $roleId);
                    });
                }
            });
        }

        if ($request->filled('status')) {
            if ($request->input('status') === 'active') {
                $query->where('users.is_active', 1);
            } elseif ($request->input('status') === 'blocked') {
                $query->where(function ($q) {
                    $q->where('users.is_active', 0)->orWhereNull('users.is_active');
                });
            }
        }

        $users = $query
            ->orderBy('users.name')
            ->paginate(15)
            ->withQueryString();

        $this->attachRoleSummaries($users);
        $roles = $this->allRoles();

        return view('access_control.admins.index', compact('users', 'roles'));
    }

    public function create()
    {
        return view('access_control.admins.create', [
            'roles' => $this->allRoles(),
        ]);
    }

    public function store(StoreAdminUserRequest $request)
    {
        DB::transaction(function () use ($request) {
            $selectedRoleIds = $this->selectedAdminRoleIds($request);
            $primaryRoleId = $selectedRoleIds[0];
            $userData = [
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'system_role_id' => $primaryRoleId,
                'is_active' => $request->boolean('is_active', true),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if (Schema::hasColumn('users', 'role_id')) {
                $userData['role_id'] = $primaryRoleId;
            }

            if (Schema::hasColumn('users', 'is_web_access')) {
                $userData['is_web_access'] = 1;
            }

            if (Schema::hasColumn('users', 'is_app_access')) {
                $userData['is_app_access'] = $request->boolean('is_app_access');
            }

            $userId = DB::table('users')->insertGetId($userData);

            $this->syncAdminRoles($userId, $selectedRoleIds);
        });

        return redirect()
            ->route('admins.index')
            ->with('success', 'Admin user created successfully.');
    }

    public function edit($admin)
    {
        $adminUser = $this->findAdmin($admin);
        abort_if(! $adminUser, 404);

        return view('access_control.admins.edit', [
            'admin' => $adminUser,
            'roles' => $this->allRoles(),
        ]);
    }

    public function update(StoreAdminUserRequest $request, $admin)
    {
        $adminUser = $this->findAdmin($admin);
        abort_if(! $adminUser, 404);
        $selectedRoleIds = $this->selectedAdminRoleIds($request, $adminUser->id);

        DB::transaction(function () use ($request, $adminUser, $selectedRoleIds) {
            $primaryRoleId = $selectedRoleIds[0];
            $userData = [
                'name' => $request->name,
                'email' => $request->email,
                'system_role_id' => $primaryRoleId,
                'is_active' => $request->boolean('is_active'),
                'updated_at' => now(),
            ];

            if (Schema::hasColumn('users', 'role_id')) {
                $userData['role_id'] = $primaryRoleId;
            }

            if ($request->filled('password')) {
                $userData['password'] = Hash::make($request->password);
            }

            if (Schema::hasColumn('users', 'is_web_access')) {
                $userData['is_web_access'] = 1;
            }

            if (Schema::hasColumn('users', 'is_app_access')) {
                $userData['is_app_access'] = $request->boolean('is_app_access');
            }

            DB::table('users')->where('id', $adminUser->id)->update($userData);

            $this->syncAdminRoles($adminUser->id, $selectedRoleIds);
        });

        return redirect()
            ->route('admins.index')
            ->with('success', 'Admin user updated successfully.');
    }

    public function destroy($admin)
    {
        $adminUser = $this->findAdmin($admin);
        abort_if(! $adminUser, 404);

        if ((int) $adminUser->id === (int) auth()->id()) {
            return back()->with('error', 'You cannot delete your own admin account.');
        }

        if (in_array('super_admin', $adminUser->assigned_role_slugs ?? [], true)) {
            return back()->with('error', 'Super Admin users cannot be deleted.');
        }

        if (Schema::hasTable('employees_new') && DB::table('employees_new')->where('user_id', $adminUser->id)->exists()) {
            return back()->with('error', 'This user is linked with an employee record and cannot be deleted here.');
        }

        DB::transaction(function () use ($adminUser) {
            DB::table('user_roles')->where('user_id', $adminUser->id)->delete();
            DB::table('users')->where('id', $adminUser->id)->delete();
        });

        return redirect()
            ->route('admins.index')
            ->with('success', 'Admin user deleted successfully.');
    }

    private function findAdmin($admin)
    {
        $adminUser = DB::table('users')
            ->leftJoin('roles as primary_roles', 'primary_roles.id', '=', 'users.system_role_id')
            ->where('users.id', $admin)
            ->select(
                'users.*',
                'primary_roles.name as role_name',
                'primary_roles.slug as role_slug'
            )
            ->first();

        if ($adminUser) {
            $adminUser->assigned_role_ids = $this->assignedAdminRoleIds($adminUser->id, $adminUser->system_role_id);
            $adminUser->assigned_role_slugs = $this->assignedRoleSlugs($adminUser->id, $adminUser->system_role_id);
        }

        return $adminUser;
    }

    private function adminRoles()
    {
        $query = DB::table('roles')->select('id', 'name', 'slug', 'status');

        if (Schema::hasColumn('roles', 'status')) {
            $query->where('status', 1);
        }

        return $query
            ->where('slug', '!=', 'employee')
            ->orderBy('name')
            ->get();
    }

    private function allRoles()
    {
        $query = DB::table('roles')->select('id', 'name', 'slug', 'status');

        if (Schema::hasColumn('roles', 'status')) {
            $query->where('status', 1);
        }

        return $query
            ->orderByRaw("CASE WHEN slug = 'super_admin' THEN 0 WHEN slug = 'admin' THEN 1 WHEN slug = 'hr_admin' THEN 2 ELSE 3 END")
            ->orderBy('name')
            ->get();
    }

    private function adminRoleIds(): array
    {
        return DB::table('roles')
            ->where('slug', '!=', 'employee')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function selectedAdminRoleIds(StoreAdminUserRequest $request, $adminUserId = null): array
    {
        $roleId = $request->input('role_id') ?: ($request->input('role_ids')[0] ?? null);

        if (! $roleId) {
            if ($adminUserId && Schema::hasTable('employees_new') && DB::table('employees_new')->where('user_id', $adminUserId)->exists()) {
                $employeeRoleId = DB::table('roles')->where('slug', 'employee')->value('id');
                if ($employeeRoleId) {
                    return [(int) $employeeRoleId];
                }
            }

            throw ValidationException::withMessages([
                'role_id' => 'Select a role.',
            ]);
        }

        return [(int) $roleId];
    }

    private function syncAdminRoles(int $userId, array $selectedRoleIds): void
    {
        if (! Schema::hasTable('user_roles')) {
            return;
        }

        // Enforce a single role per user: take only the first selected role.
        $selectedRoleIds = array_slice(array_unique(array_filter(array_map('intval', $selectedRoleIds))), 0, 1);

        DB::table('user_roles')
            ->where('user_id', $userId)
            ->delete();

        foreach ($selectedRoleIds as $roleId) {
            DB::table('user_roles')->updateOrInsert(
                ['user_id' => $userId, 'role_id' => $roleId],
                ['created_at' => now(), 'updated_at' => now()]
            );
        }

        // Safety net: ensure no stale extra rows exist for this user.
        if (! empty($selectedRoleIds)) {
            $keptRoleId = (int) $selectedRoleIds[0];
            DB::table('user_roles')
                ->where('user_id', $userId)
                ->where('role_id', '!=', $keptRoleId)
                ->delete();
        }

        if (class_exists(SidebarS::class)) {
            app(SidebarS::class)->clearCache($userId);
        }
    }

    private function assignedAdminRoleIds(int $userId, $systemRoleId = null): array
    {
        if ($systemRoleId) {
            return [(int) $systemRoleId];
        }

        if (Schema::hasTable('user_roles')) {
            $first = DB::table('user_roles')->where('user_id', $userId)->value('role_id');
            if ($first) {
                return [(int) $first];
            }
        }

        return [];
    }

    private function assignedRoleSlugs(int $userId, $systemRoleId = null): array
    {
        $roleIds = $this->assignedAdminRoleIds($userId, $systemRoleId);

        return DB::table('roles')
            ->whereIn('id', $roleIds)
            ->pluck('slug')
            ->filter()
            ->values()
            ->all();
    }

    private function attachRoleSummaries($users): void
    {
        $collection = $users->getCollection();
        $userIds = $collection->pluck('id')->map(fn ($id) => (int) $id)->all();

        if (empty($userIds)) {
            return;
        }

        $pivotRoles = collect();

        if (Schema::hasTable('user_roles')) {
            $pivotRoles = DB::table('user_roles')
                ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                ->whereIn('user_roles.user_id', $userIds)
                ->select('user_roles.user_id', 'roles.id', 'roles.name', 'roles.slug')
                ->get()
                ->groupBy('user_id');
        }

        $users->setCollection($collection->map(function ($user) use ($pivotRoles) {
            $primaryName = $user->primary_role_name;
            $primarySlug = $user->primary_role_slug;

            if (! $primaryName) {
                $firstPivot = $pivotRoles->get($user->id, collect())->first();
                $primaryName = $firstPivot?->name;
                $primarySlug = $firstPivot?->slug;
            }

            $user->role_name = $primaryName ?: '-';
            $user->role_slug = $primarySlug;
            $user->role_slugs = $primarySlug ? [$primarySlug] : [];

            return $user;
        }));
    }
}
