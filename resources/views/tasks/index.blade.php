@extends('layouts.app')

@section('title', 'Task Board')
@section('page_title', 'Work Task Management')

@section('content')
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('tasks.index') }}" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-dark">Search Tasks</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Task number, title, description..." value="{{ $filters['search'] ?? '' }}">
                </div>
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold text-dark">Priority</label>
                <select name="priority" class="form-select form-select-sm">
                    <option value="">All Priorities</option>
                    <option value="critical" {{ ($filters['priority'] ?? '') === 'critical' ? 'selected' : '' }}>Critical</option>
                    <option value="high" {{ ($filters['priority'] ?? '') === 'high' ? 'selected' : '' }}>High</option>
                    <option value="medium" {{ ($filters['priority'] ?? '') === 'medium' ? 'selected' : '' }}>Medium</option>
                    <option value="low" {{ ($filters['priority'] ?? '') === 'low' ? 'selected' : '' }}>Low</option>
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold text-dark">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    <option value="pending" {{ ($filters['status'] ?? '') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="in_progress" {{ ($filters['status'] ?? '') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                    <option value="completed" {{ ($filters['status'] ?? '') === 'completed' ? 'selected' : '' }}>Completed</option>
                    <option value="cancelled" {{ ($filters['status'] ?? '') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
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

            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary w-100"><i class="bi bi-funnel me-1"></i> Filter</button>
                <a href="{{ route('tasks.index') }}" class="btn btn-sm btn-light border"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-bold text-dark"><i class="bi bi-check2-square text-primary me-2"></i>Task Register ({{ $tasks->total() }})</span>
        @can('create', App\Models\Task::class)
            <a href="{{ route('tasks.create') }}" class="btn btn-sm btn-primary shadow-sm">
                <i class="bi bi-plus-lg me-1"></i> Create Task
            </a>
        @endcan
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr class="small text-muted">
                    <th>Task ID & Title</th>
                    <th>Department</th>
                    <th>Assignee</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Due Date</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tasks as $task)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <div>
                                    <a href="{{ route('tasks.show', $task) }}" class="fw-bold text-dark text-decoration-none">
                                        {{ $task->title }}
                                    </a>
                                    <div class="text-xs text-muted font-monospace">
                                        {{ $task->task_number }} • Created by {{ $task->creator?->name }}
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ $task->department?->code }}</span>
                        </td>
                        <td>
                            <div class="small fw-medium text-dark">{{ $task->assignedUser?->name ?? 'Unassigned' }}</div>
                        </td>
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
                        <td class="small">
                            @if($task->due_date)
                                @php
                                    $isOverdue = $task->due_date->isPast() && !$task->isCompleted();
                                @endphp
                                <span class="{{ $isOverdue ? 'text-danger fw-bold' : 'text-muted' }}">
                                    {{ $task->due_date->format('M d, Y') }}
                                    @if($isOverdue) <i class="bi bi-exclamation-circle-fill text-danger ms-1" title="Overdue"></i> @endif
                                </span>
                            @else
                                <span class="text-muted">No deadline</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('tasks.show', $task) }}" class="btn btn-light border" title="View Details">
                                    <i class="bi bi-eye"></i>
                                </a>

                                @can('update', $task)
                                    <a href="{{ route('tasks.edit', $task) }}" class="btn btn-light border" title="Edit Task">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                @endcan

                                @can('delete', $task)
                                    <form action="{{ route('tasks.destroy', $task) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this task?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-light border text-danger" title="Delete Task">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">No tasks found matching current filters.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($tasks->hasPages())
        <div class="card-footer bg-white d-flex justify-content-end py-2">
            {{ $tasks->links() }}
        </div>
    @endif
</div>
@endsection
