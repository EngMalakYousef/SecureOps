@extends('layouts.app')

@section('title', 'Employee Workspace')
@section('page_title', 'My Workstation Dashboard')

@section('content')
<div class="row g-3 mb-4">
    <!-- Stat 1: Assigned Tasks -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-semibold text-uppercase">Assigned Tasks</div>
                <h3 class="fw-bold mb-0 text-dark mt-1">{{ $metrics['assigned_tasks'] }}</h3>
                <small class="text-primary fw-medium">{{ $metrics['in_progress_tasks'] }} Currently Active</small>
            </div>
            <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                <i class="bi bi-list-check"></i>
            </div>
        </div>
    </div>

    <!-- Stat 2: Pending Tasks -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-semibold text-uppercase">Pending Tasks</div>
                <h3 class="fw-bold mb-0 text-dark mt-1">{{ $metrics['pending_tasks'] }}</h3>
                <small class="text-warning fw-semibold">To be started</small>
            </div>
            <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                <i class="bi bi-clock-history"></i>
            </div>
        </div>
    </div>

    <!-- Stat 3: Completed Tasks -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-semibold text-uppercase">Completed</div>
                <h3 class="fw-bold mb-0 text-dark mt-1">{{ $metrics['completed_tasks'] }}</h3>
                <small class="text-success fw-medium"><i class="bi bi-check-all me-1"></i>Delivered</small>
            </div>
            <div class="stat-icon bg-success bg-opacity-10 text-success">
                <i class="bi bi-patch-check-fill"></i>
            </div>
        </div>
    </div>

    <!-- Stat 4: Support Tickets -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-semibold text-uppercase">My Tickets</div>
                <h3 class="fw-bold mb-0 text-dark mt-1">{{ $metrics['my_tickets'] }}</h3>
                <small class="text-danger fw-semibold">{{ $metrics['open_tickets'] }} Open Cases</small>
            </div>
            <div class="stat-icon bg-info bg-opacity-10 text-info">
                <i class="bi bi-headset"></i>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- Urgent Tasks Assigned to Me -->
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark"><i class="bi bi-calendar-event-fill text-warning me-2"></i>My Active Assignments</span>
                <a href="{{ route('tasks.index') }}" class="btn btn-sm btn-outline-primary">All Tasks</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-muted">
                            <th>Task</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Due Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($urgentTasks as $task)
                            <tr>
                                <td>
                                    <a href="{{ route('tasks.show', $task) }}" class="fw-semibold text-dark text-decoration-none">
                                        {{ Str::limit($task->title, 35) }}
                                    </a>
                                    <div class="text-xs text-muted">{{ $task->task_number }}</div>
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
                                <td class="small text-muted">
                                    {{ $task->due_date ? $task->due_date->format('M d, Y') : 'No deadline' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">
                                    <i class="bi bi-emoji-smile text-success fs-3 d-block mb-1"></i>
                                    All caught up! No active tasks assigned to you.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- My Support Tickets & Activity -->
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark"><i class="bi bi-ticket-perforated-fill text-primary me-2"></i>My Support Inquiries</span>
                <a href="{{ route('tickets.create') }}" class="btn btn-sm btn-primary">
                    <i class="bi bi-plus-lg me-1"></i> New Ticket
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-muted">
                            <th>Subject</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Created</th>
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
                                <td class="small text-muted">{{ $ticket->created_at->diffForHumans() }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">You haven't opened any support tickets yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
