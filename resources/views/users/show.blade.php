@extends('layouts.app')

@section('title', 'User Details - ' . $user->name)
@section('page_title', 'Workforce Dossier')

@section('content')
<div class="row g-4">
    <!-- User Card -->
    <div class="col-lg-4">
        <div class="card shadow-sm text-center p-4">
            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold mx-auto mb-3" style="width: 72px; height: 72px; font-size: 1.75rem;">
                {{ strtoupper(substr($user->name, 0, 2)) }}
            </div>
            <h5 class="fw-bold mb-1 text-dark">{{ $user->name }}</h5>
            <div class="text-muted small mb-2">{{ $user->job_title ?? 'Employee' }}</div>
            <div class="d-flex justify-content-center gap-2 mb-3">
                <span class="badge {{ $user->isAdmin() ? 'bg-danger' : ($user->isManager() ? 'bg-primary' : 'bg-secondary') }} px-3 py-1">
                    {{ $user->role?->name }}
                </span>
                <span class="badge bg-light text-dark border px-3 py-1">{{ $user->department?->name ?? 'No Department' }}</span>
            </div>

            <hr class="my-3">

            <div class="text-start small">
                <div class="mb-2">
                    <span class="text-muted d-block">Email Address:</span>
                    <span class="fw-semibold text-dark">{{ $user->email }}</span>
                </div>
                <div class="mb-2">
                    <span class="text-muted d-block">Phone:</span>
                    <span class="text-dark">{{ $user->phone ?? 'Not provided' }}</span>
                </div>
                <div class="mb-2">
                    <span class="text-muted d-block">Account Status:</span>
                    <span class="badge bg-{{ $user->status === 'active' ? 'success' : 'danger' }} bg-opacity-10 text-{{ $user->status === 'active' ? 'success' : 'danger' }} fw-semibold text-capitalize">{{ $user->status }}</span>
                </div>
                <div class="mb-2">
                    <span class="text-muted d-block">Registered Since:</span>
                    <span class="text-dark">{{ $user->created_at->format('M d, Y') }}</span>
                </div>
                <div class="mb-2">
                    <span class="text-muted d-block">Last Login:</span>
                    <span class="text-dark">{{ $user->last_login_at ? $user->last_login_at->format('M d, Y h:i A') : 'Never' }}</span>
                </div>
                <div>
                    <span class="text-muted d-block">Last Known IP:</span>
                    <span class="font-monospace text-muted">{{ $user->last_login_ip ?? 'None' }}</span>
                </div>
            </div>

            @can('manageRoles', App\Models\User::class)
                <div class="mt-4 pt-3 border-top d-flex gap-2">
                    <a href="{{ route('users.edit', $user) }}" class="btn btn-sm btn-outline-primary flex-grow-1">
                        <i class="bi bi-pencil me-1"></i> Edit Account
                    </a>
                </div>
            @endcan
        </div>
    </div>

    <!-- Right Side: Assigned Tasks & Tickets -->
    <div class="col-lg-8">
        <!-- Assigned Tasks -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark"><i class="bi bi-check2-square text-primary me-2"></i>Recent Assigned Tasks</span>
                <span class="badge bg-light text-dark border">{{ $user->assignedTasks->count() }} Total</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                    <thead class="table-light">
                        <tr class="small text-muted">
                            <th>Task</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Due</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($user->assignedTasks as $task)
                            <tr>
                                <td>
                                    <a href="{{ route('tasks.show', $task) }}" class="fw-semibold text-dark text-decoration-none">
                                        {{ Str::limit($task->title, 40) }}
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
                                <td class="text-muted">{{ $task->due_date ? $task->due_date->format('M d, Y') : 'No deadline' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-3 text-muted">No assigned tasks.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Support Tickets Created -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark"><i class="bi bi-headset text-info me-2"></i>Support Inquiries Created</span>
                <span class="badge bg-light text-dark border">{{ $user->createdTickets->count() }} Total</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                    <thead class="table-light">
                        <tr class="small text-muted">
                            <th>Ticket</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($user->createdTickets as $ticket)
                            <tr>
                                <td>
                                    <a href="{{ route('tickets.show', $ticket) }}" class="fw-semibold text-dark text-decoration-none">
                                        {{ Str::limit($ticket->subject, 40) }}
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
                                <td class="text-muted">{{ $ticket->created_at->diffForHumans() }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-3 text-muted">No tickets filed by this user.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Security Event Logs -->
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <span class="fw-bold text-dark"><i class="bi bi-shield-check text-success me-2"></i>Recent Security Audit Activity</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                    <thead class="table-light">
                        <tr class="small text-muted">
                            <th>Event</th>
                            <th>IP Address</th>
                            <th>Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($auditLogs as $log)
                            <tr>
                                <td><span class="badge bg-light text-dark border font-monospace">{{ $log->event }}</span></td>
                                <td class="font-monospace text-muted small">{{ $log->ip_address }}</td>
                                <td class="text-muted small">{{ $log->created_at->diffForHumans() }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center py-3 text-muted">No security events logged for this user.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
