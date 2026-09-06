@extends('layouts.app')

@section('title', 'Departments')
@section('page_title', 'Organization Departments')

@section('content')
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('departments.index') }}" class="row g-3 align-items-end">
            <div class="col-md-6">
                <label class="form-label small fw-semibold text-dark">Search Department</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Department name, code, description..." value="{{ request('search') }}">
                </div>
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold text-dark">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>

            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-funnel me-1"></i> Filter</button>
                <a href="{{ route('departments.index') }}" class="btn btn-sm btn-light border"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-bold text-dark"><i class="bi bi-building text-primary me-2"></i>Departments Directory ({{ $departments->total() }})</span>
        @can('create', App\Models\Department::class)
            <a href="{{ route('departments.create') }}" class="btn btn-sm btn-primary shadow-sm">
                <i class="bi bi-plus-lg me-1"></i> New Department
            </a>
        @endcan
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr class="small text-muted">
                    <th>Department</th>
                    <th>Manager</th>
                    <th>Members</th>
                    <th>Active Tasks</th>
                    <th>Open Tickets</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($departments as $dept)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="bg-primary bg-opacity-10 text-primary fw-bold rounded p-2 me-3 text-center" style="width: 44px;">
                                    {{ $dept->code }}
                                </div>
                                <div>
                                    <a href="{{ route('departments.show', $dept) }}" class="fw-bold text-dark text-decoration-none">
                                        {{ $dept->name }}
                                    </a>
                                    <div class="text-xs text-muted">{{ Str::limit($dept->description, 50) }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            @if($dept->manager)
                                <div class="fw-medium text-dark">{{ $dept->manager->name }}</div>
                                <div class="text-xs text-muted">{{ $dept->manager->email }}</div>
                            @else
                                <span class="text-muted fst-italic">No Manager Assigned</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ $dept->users_count }} Staff</span>
                        </td>
                        <td>
                            <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25">
                                {{ $dept->tasks_count }} Tasks
                            </span>
                        </td>
                        <td>
                            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25">
                                {{ $dept->tickets_count }} Tickets
                            </span>
                        </td>
                        <td>
                            <span class="badge bg-{{ $dept->status === 'active' ? 'success' : 'secondary' }} bg-opacity-10 text-{{ $dept->status === 'active' ? 'success' : 'secondary' }} border border-{{ $dept->status === 'active' ? 'success' : 'secondary' }} border-opacity-25 text-capitalize px-2 py-1">
                                {{ $dept->status }}
                            </span>
                        </td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('departments.show', $dept) }}" class="btn btn-light border" title="View Department">
                                    <i class="bi bi-eye"></i>
                                </a>

                                @can('update', $dept)
                                    <a href="{{ route('departments.edit', $dept) }}" class="btn btn-light border" title="Edit Department">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                @endcan

                                @can('delete', $dept)
                                    <form action="{{ route('departments.destroy', $dept) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this department?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-light border text-danger" title="Delete Department">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">No departments found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($departments->hasPages())
        <div class="card-footer bg-white d-flex justify-content-end py-2">
            {{ $departments->links() }}
        </div>
    @endif
</div>
@endsection
