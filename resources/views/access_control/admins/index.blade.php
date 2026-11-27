@extends('layouts.panel', ['active' => 'access_control'])

@section('page_title', 'Admin Users')

@section('_head')
@include('access_control.partials.styles')
@endsection

@section('_content')
<div class="ac-page">
    <div class="ac-container">
        @include('access_control.partials.nav')
        <!-- Premium Purple Gradient Hero -->
        <div class="ac-header">
            <div>
                <div class="ac-kicker">
                    <i class="fas fa-users-cog"></i> HRMS &bull; ACCESS CONTROL
                </div>
                <h1 class="ac-title">Administrative Access</h1>
                <p class="ac-subtitle">Manage console administrators and system operators without affecting general employee data.</p>
            </div>
            <!-- Dynamic Glassmorphic Account Count Badge -->
            <div style="background: rgba(255, 255, 255, 0.15); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); border: 1px solid rgba(255, 255, 255, 0.25); border-radius: 16px; padding: 12px 20px; min-width: 145px; text-align: center; color: #fff; box-shadow: 0 8px 32px rgba(0, 0, 0, 0.05); display: flex; flex-direction: column; align-items: center; justify-content: center;">
                <div style="font-size: 26px; font-weight: 900; line-height: 1;">{{ $users->total() ?? $users->count() }}</div>
                <div style="font-size: 9px; font-weight: 850; text-transform: uppercase; letter-spacing: 1px; margin-top: 4px; color: rgba(255, 255, 255, 0.85); white-space: nowrap;">Admin Accounts</div>
            </div>
        </div>

        @include('access_control.partials.flash')

        <!-- Table Listing Card -->
        <div class="ac-card">
            <div class="ac-table-header">
                <div class="ac-table-head-left">
                    <div class="ac-icon-box"><i class="fas fa-users-cog"></i></div>
                    <div>
                        <h5 class="ac-table-title">Admin Account Registry</h5>
                        <p class="ac-table-subtitle">Review active administrator logins, assigned roles, and application credentials.</p>
                    </div>
                </div>
                <!-- Add Button moved here -->
                <div>
                    <a href="{{ route('admins.create') }}" class="ac-btn ac-btn-primary" style="background: linear-gradient(135deg, var(--ac-primary), var(--ac-secondary)) !important; color: #fff !important; height: 38px; border-radius: 11px; padding: 0 16px; font-weight: 850; font-size: 13px; display: inline-flex; align-items: center; gap: 8px;">
                        <i class="fas fa-plus-circle"></i> Add Admin
                    </a>
                </div>
            </div>

            <!-- Server-side filters (triggered on Search button click) -->
            <div class="ac-filter-wrapper">
                <form method="GET" action="{{ route('admins.index') }}" id="adminFilterForm">
                    <div class="ac-filter-row">
                        <div class="ac-filter-col">
                            <label class="ac-filter-label">Search Name</label>
                            <input type="text" name="name" id="filterName" class="ac-filter-control" placeholder="Search by name..." value="{{ request('name') }}">
                        </div>
                        <div class="ac-filter-col">
                            <label class="ac-filter-label">Search Email</label>
                            <input type="text" name="email" id="filterEmail" class="ac-filter-control" placeholder="Search by email..." value="{{ request('email') }}">
                        </div>
                        <div class="ac-filter-col">
                            <label class="ac-filter-label">Role Filter</label>
                            <select name="role_id" id="filterRole" class="ac-filter-control select2-searchable">
                                <option value="">All Roles</option>
                                @foreach(($roles ?? []) as $role)
                                    <option value="{{ $role->id }}" {{ (string) request('role_id') === (string) $role->id ? 'selected' : '' }}>
                                        {{ $role->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="ac-filter-col">
                            <label class="ac-filter-label">Status State</label>
                            <select name="status" id="filterStatus" class="ac-filter-control select2-searchable">
                                <option value="">All Statuses</option>
                                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                                <option value="blocked" {{ request('status') === 'blocked' ? 'selected' : '' }}>Blocked / Inactive</option>
                            </select>
                        </div>
                        <div style="flex: 0 0 auto; display: flex; align-items: flex-end; gap: 8px;">
                            <button type="submit" class="ac-btn ac-btn-primary" style="height: 38px; border-radius: 9px; background: linear-gradient(135deg, var(--ac-primary), var(--ac-secondary)) !important; border: none !important; color: #fff !important; font-weight: 850; display: inline-flex; align-items: center; gap: 6px; font-size: 12px; padding: 0 18px; cursor: pointer;">
                                <i class="fas fa-search"></i> Search
                            </button>
                            <a href="{{ route('admins.index') }}" class="ac-btn" style="height: 38px; border-radius: 9px; background: #F1F5F9; border-color: #E2E8F0; color: #475569; font-weight: 850; display: inline-flex; align-items: center; gap: 6px; font-size: 12px; padding: 0 14px; text-decoration: none;">
                                <i class="fas fa-undo"></i> Reset
                            </a>
                        </div>
                    </div>
                </form>
            </div>

            <div class="ac-table-wrap">
                <table class="table mb-0 ac-table">
                    <thead>
                        <tr>
                            <th>User Name</th>
                            <th>Email Address</th>
                            <th>Primary Role</th>
                            <th>Web Console</th>
                            <th>Mobile App</th>
                            <th>Status</th>
                            <th width="110" class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $user)
                            <tr>
                                <td class="admin-name-cell">
                                    <div style="font-weight: 800; color: var(--ac-text); font-size: 14px;">{{ $user->name }}</div>
                                </td>
                                <td class="admin-email-cell"><span class="text-muted" style="font-weight: 600;">{{ $user->email }}</span></td>
                                <td class="admin-role-cell">
                                    <span class="admin-role-badge d-inline-flex" style="font-size: 11px; background: var(--ac-soft); color: var(--ac-primary); font-weight: 800; border-radius: 6px; padding: 2px 8px; border: 1px solid rgba(75, 0, 232, 0.12);">
                                        {{ $user->role_name ?? 'No Role' }}
                                    </span>
                                </td>
                                <td class="admin-web-cell">
                                    @if($user->is_web_access)
                                    <span class="ac-pill ac-pill-on"><i class="fas fa-desktop mr-1"></i> Enabled</span>
                                    @else
                                    <span class="ac-pill ac-pill-off"><i class="fas fa-ban mr-1"></i> Disabled</span>
                                    @endif
                                </td>
                                <td class="admin-app-cell">
                                    @if($user->is_app_access)
                                    <span class="ac-pill ac-pill-on"><i class="fas fa-mobile-alt mr-1"></i> Enabled</span>
                                    @else
                                    <span class="ac-pill"><i class="fas fa-times mr-1"></i> Disabled</span>
                                    @endif
                                </td>
                                <td class="admin-status-cell">
                                    @if($user->is_active)
                                    <span class="ac-pill ac-pill-on"><i class="fas fa-check-circle mr-1"></i> Active</span>
                                    @else
                                    <span class="ac-pill ac-pill-off"><i class="fas fa-user-slash mr-1"></i> Blocked</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="ac-actions justify-content-end">
                                        <a href="{{ route('admins.edit', $user->id) }}" class="ac-icon-btn" title="Edit Access Details">
                                            <i class="fas fa-edit text-warning"></i>
                                        </a>
                                        @if(! in_array('super_admin', $user->role_slugs ?? [], true) && (int) $user->id !== (int) auth()->id())
                                            <form action="{{ route('admins.destroy', $user->id) }}" method="POST" class="m-0" onsubmit="return confirm('Delete this admin user?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="ac-icon-btn ac-icon-danger" title="Revoke Admin Access">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-5">
                                    <div style="font-size: 24px; color: var(--ac-muted);"><i class="fas fa-users-slash"></i></div>
                                    <h6 class="mt-3 font-weight-bold">No Admin Users Configured</h6>
                                    <p class="small mb-0">Publish custom admin keys to allocate administrative privileges.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($users->hasPages() || $users->total() > 0)
            <div class="border-top bg-white">
                {{ $users->appends(request()->query())->links('vendor.pagination.orbo') }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
