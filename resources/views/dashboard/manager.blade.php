@extends('layouts.app')

@section('title', 'Department Overview')
@section('page_title', 'Department Management Dashboard')

@section('content')
<div class="row mb-3 align-items-center">
    <div class="col-md-8">
        <h4 class="fw-bold text-dark mb-1">{{ $department->name }} ({{ $department->code }})</h4>
        <p class="text-muted small mb-0">{{ $department->description }}</p>
    </div>
    <div class="col-md-4 text-md-end mt-2 mt-md-0">
        <a href="{{ route('tasks.create') }}" class="btn btn-primary btn-sm me-2 shadow-sm">
            <i class="bi bi-plus-lg me-1"></i> New Department Task
        </a>
    </div>
</div>

<div class="row g-3 mb-4">
    <!-- Stat 1: Members -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-semibold text-uppercase">Team Members</div>
                <h3 class="fw-bold mb-0 text-dark mt-1">{{ $metrics['department_members'] }}</h3>
                <small class="text-success fw-medium">Active Staff</small>
            </div>
            <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                <i class="bi bi-people-fill"></i>
            </div>
        </div>
    </div>

    <!-- Stat 2: Active Tasks -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-semibold text-uppercase">Department Tasks</div>
                <h3 class="fw-bold mb-0 text-dark mt-1">{{ $metrics['total_tasks'] }}</h3>
                <small class="text-warning fw-semibold">{{ $metrics['in_progress_tasks'] }} In Progress</small>
            </div>
            <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                <i class="bi bi-check2-square"></i>
            </div>
        </div>
    </div>

    <!-- Stat 3: Critical Tasks -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-semibold text-uppercase">Critical Urgency</div>
                <h3 class="fw-bold mb-0 text-dark mt-1">{{ $metrics['critical_tasks'] }}</h3>
                <small class="text-danger fw-semibold">Requires Attention</small>
            </div>
            <div class="stat-icon bg-danger bg-opacity-10 text-danger">
                <i class="bi bi-exclamation-triangle-fill"></i>
            </div>
        </div>
    </div>

    <!-- Stat 4: Support Tickets -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-semibold text-uppercase">Open Inquiries</div>
                <h3 class="fw-bold mb-0 text-dark mt-1">{{ $metrics['open_tickets'] }}</h3>
                <small class="text-primary fw-semibold">{{ $metrics['in_progress_tickets'] }} Under Investigation</small>
            </div>
            <div class="stat-icon bg-info bg-opacity-10 text-info">
                <i class="bi bi-headset"></i>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- Department Tasks -->
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark"><i class="bi bi-list-task text-primary me-2"></i>Department Active Tasks</span>
                <a href="{{ route('tasks.index') }}" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-muted">
                            <th>Task</th>
                            <th>Assignee</th>
                            <th>Priority</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentTasks as $task)
                            <tr>
                                <td>
                                    <a href="{{ route('tasks.show', $task) }}" class="fw-semibold text-dark text-decoration-none">
                                        {{ Str::limit($task->title, 32) }}
                                    </a>
                                    <div class="text-xs text-muted">{{ $task->task_number }}</div>
                                </td>
                                <td class="small">{{ $task->assignedUser?->name ?? 'Unassigned' }}</td>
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
                                <td colspan="4" class="text-center py-4 text-muted">No department tasks yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Department Tickets -->
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark"><i class="bi bi-ticket-detailed-fill text-info me-2"></i>Department Support Tickets</span>
                <a href="{{ route('tickets.index') }}" class="btn btn-sm btn-outline-info">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-muted">
                            <th>Ticket</th>
                            <th>Requester</th>
                            <th>Priority</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentTickets as $ticket)
                            <tr>
                                <td>
                                    <a href="{{ route('tickets.show', $ticket) }}" class="fw-semibold text-dark text-decoration-none">
                                        {{ Str::limit($ticket->subject, 32) }}
                                    </a>
                                    <div class="text-xs text-muted">{{ $ticket->ticket_number }}</div>
                                </td>
                                <td class="small">{{ $ticket->creator?->name }}</td>
                                <td>
                                    <span class="badge badge-priority-{{ $ticket->priority }} text-capitalize px-2 py-1">
                                        {{ $ticket->priority }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-status-{{ $ticket->status }} text-capitalize px-2 py-1">
                                        {{ str_replace('_', ' ', $ticket->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">No support tickets routed to this department.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
