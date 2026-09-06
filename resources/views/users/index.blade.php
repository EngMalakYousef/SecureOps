@extends('layouts.app')

@section('title', 'Workforce & RBAC')
@section('page_title', 'User Management & Access Control')

@section('content')
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('users.index') }}" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-dark">Search User</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Name, email, job title..." value="{{ $filters['search'] ?? '' }}">
                </div>
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold text-dark">Role</label>
                <select name="role" class="form-select form-select-sm">
                    <option value="">All Roles</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->id }}" {{ ($filters['role'] ?? '') == $role->id ? 'selected' : '' }}>
                            {{ $role->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold text-dark">Department</label>
                <select name="department" class="form-select form-select-sm">
                    <option value="">All Departments</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" {{ ($filters['department'] ?? '') == $dept->id ? 'selected' : '' }}>
                            {{ $dept->name }} ({{ $dept->code }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold text-dark">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    <option value="active" {{ ($filters['status'] ?? '') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ ($filters['status'] ?? '') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    <option value="suspended" {{ ($filters['status'] ?? '') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                </select>
            </div>

            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-funnel me-1"></i> Filter</button>
                <a href="{{ route('users.index') }}" class="btn btn-sm btn-light border"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-bold text-dark"><i class="bi bi-people-fill text-primary me-2"></i>Organization Workforce ({{ $users->total() }})</span>
        @can('create', App\Models\User::class)
            <a href="{{ route('users.create') }}" class="btn btn-sm btn-primary shadow-sm">
                <i class="bi bi-person-plus-fill me-1"></i> Add New User
            </a>
        @endcan
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr class="small text-muted">
                    <th>Employee</th>
                    <th>Role & Department</th>
                    <th>Status</th>
                    <th>Last Active</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="bg-light text-dark border rounded-circle d-flex align-items-center justify-content-center fw-bold me-2" style="width: 38px; height: 38px; font-size: 0.85rem;">
                                    {{ strtoupper(substr($user->name, 0, 2)) }}
                                </div>
                                <div>
                                    <a href="{{ route('users.show', $user) }}" class="fw-bold text-dark text-decoration-none">
                                        {{ $user->name }}
                                    </a>
                                    <div class="text-xs text-muted">{{ $user->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div>
                                <span class="badge {{ $user->isAdmin() ? 'bg-danger' : ($user->isManager() ? 'bg-primary' : 'bg-secondary') }} px-2 py-1">
                                    {{ $user->role?->name ?? 'None' }}
                                </span>
                            </div>
                            <small class="text-muted">{{ $user->department?->name ?? 'Unassigned' }}</small>
                        </td>
                        <td>
                            @if($user->status === 'active')
                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">
                                    <i class="bi bi-dot"></i> Active
                                </span>
                            @elseif($user->status === 'inactive')
                                <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 px-2 py-1">
                                    <i class="bi bi-dot"></i> Inactive
                                </span>
                            @else
                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1">
                                    <i class="bi bi-dot"></i> Suspended
                                </span>
                            @endif
                        </td>
                        <td class="small text-muted">
                            {{ $user->last_login_at ? $user->last_login_at->diffForHumans() : 'Never' }}
                        </td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('users.show', $user) }}" class="btn btn-light border" title="View Profile">
                                    <i class="bi bi-eye"></i>
                                </a>

                                @can('manageRoles', App\Models\User::class)
                                    <a href="{{ route('users.edit', $user) }}" class="btn btn-light border" title="Edit User">
                                        <i class="bi bi-pencil"></i>
                                    </a>

                                    @if($user->id !== Auth::id())
                                        <form action="{{ route('users.toggle-status', $user) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-light border {{ $user->status === 'active' ? 'text-warning' : 'text-success' }}" title="{{ $user->status === 'active' ? 'Disable Account' : 'Activate Account' }}">
                                                <i class="bi {{ $user->status === 'active' ? 'bi-person-slash' : 'bi-person-check' }}"></i>
                                            </button>
                                        </form>

                                        <form action="{{ route('users.destroy', $user) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this user?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-light border text-danger" title="Delete User">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted">No users found matching the filter criteria.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($users->hasPages())
        <div class="card-footer bg-white d-flex justify-content-end py-2">
            {{ $users->links() }}
        </div>
    @endif
</div>
@endsection
