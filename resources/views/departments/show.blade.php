@extends('layouts.app')

@section('title', 'Department - ' . $department->name)
@section('page_title', 'Department Dossier')

@section('content')
<div class="row g-4">
    <!-- Left Column: Department Metadata -->
    <div class="col-lg-4">
        <div class="card shadow-sm p-4 text-center">
            <div class="bg-primary bg-opacity-10 text-primary fw-bold rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 72px; height: 72px; font-size: 1.5rem;">
                {{ $department->code }}
            </div>
            <h5 class="fw-bold mb-1 text-dark">{{ $department->name }}</h5>
            <p class="text-muted small mb-3">{{ $department->description ?? 'No description provided.' }}</p>

            <hr class="my-3">

            <div class="text-start small">
                <div class="mb-2">
                    <span class="text-muted d-block">Department Head / Manager:</span>
                    @if($department->manager)
                        <span class="fw-semibold text-dark">{{ $department->manager->name }}</span>
                        <div class="text-xs text-muted">{{ $department->manager->email }}</div>
                    @else
                        <span class="text-muted fst-italic">Vacant / Unassigned</span>
                    @endif
                </div>
                <div class="mb-2">
                    <span class="text-muted d-block">Operating Status:</span>
                    <span class="badge bg-{{ $department->status === 'active' ? 'success' : 'secondary' }} bg-opacity-10 text-{{ $department->status === 'active' ? 'success' : 'secondary' }} fw-semibold text-capitalize">{{ $department->status }}</span>
                </div>
                <div class="mb-2">
                    <span class="text-muted d-block">Department Code:</span>
                    <span class="font-monospace text-dark">{{ $department->code }}</span>
                </div>
                <div>
                    <span class="text-muted d-block">Created On:</span>
                    <span class="text-dark">{{ $department->created_at->format('M d, Y') }}</span>
                </div>
            </div>

            @can('update', $department)
                <div class="mt-4 pt-3 border-top d-flex gap-2">
                    <a href="{{ route('departments.edit', $department) }}" class="btn btn-sm btn-outline-primary flex-grow-1">
                        <i class="bi bi-pencil me-1"></i> Edit Department
                    </a>
                </div>
            @endcan
        </div>
    </div>

    <!-- Right Column: Staff Members, Active Tasks, Open Tickets -->
    <div class="col-lg-8">
        <!-- Members List -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark"><i class="bi bi-people text-primary me-2"></i>Department Workforce</span>
                <span class="badge bg-light text-dark border">{{ $department->users->count() }} Staff</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                    <thead class="table-light">
                        <tr class="small text-muted">
                            <th>Employee</th>
                            <th>Role</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($department->users as $member)
                            <tr>
                                <td>
                                    <a href="{{ route('users.show', $member) }}" class="fw-bold text-dark text-decoration-none">
                                        {{ $member->name }}
                                    </a>
                                    <div class="text-xs text-muted">{{ $member->email }} • {{ $member->job_title ?? 'Staff' }}</div>
                                </td>
                                <td><span class="badge bg-light text-dark border">{{ $member->role?->name }}</span></td>
                                <td><span class="badge bg-success bg-opacity-10 text-success">{{ $member->status }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center py-3 text-muted">No staff members in this department.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Tasks -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark"><i class="bi bi-check2-square text-warning me-2"></i>Recent Department Tasks</span>
                <a href="{{ route('tasks.index', ['department' => $department->id]) }}" class="btn btn-sm btn-outline-primary">View All Tasks</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                    <thead class="table-light">
                        <tr class="small text-muted">
                            <th>Task</th>
                            <th>Assignee</th>
                            <th>Priority</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($department->tasks as $task)
                            <tr>
                                <td>
                                    <a href="{{ route('tasks.show', $task) }}" class="fw-semibold text-dark text-decoration-none">
                                        {{ Str::limit($task->title, 35) }}
                                    </a>
                                    <div class="text-xs text-muted">{{ $task->task_number }}</div>
                                </td>
                                <td>{{ $task->assignedUser?->name ?? 'Unassigned' }}</td>
                                <td>
                                    <span class="badge badge-priority-{{ $task->priority }} text-capitalize px-2 py-1">
                                        {{ $task->priority }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-status-{{ $task->status }} text-capitalize px-2 py-1">
                                        {{ str_replace('_', ' ', $task->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-3 text-muted">No tasks in this department.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
