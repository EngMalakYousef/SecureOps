@extends('layouts.app')

@section('title', 'Admin Command Center')
@section('page_title', 'Executive System Dashboard')

@section('content')
<div class="row g-3 mb-4">
    <!-- Stat 1: Total Users -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-semibold text-uppercase">Total Workforce</div>
                <h3 class="fw-bold mb-0 text-dark mt-1">{{ $metrics['total_users'] }}</h3>
                <small class="text-success fw-medium"><i class="bi bi-check-circle me-1"></i>{{ $metrics['active_users'] }} Active Accounts</small>
            </div>
            <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                <i class="bi bi-people-fill"></i>
            </div>
        </div>
    </div>

    <!-- Stat 2: Active Departments -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-semibold text-uppercase">Departments</div>
                <h3 class="fw-bold mb-0 text-dark mt-1">{{ $metrics['total_departments'] }}</h3>
                <small class="text-muted">Organizational Units</small>
            </div>
            <div class="stat-icon bg-info bg-opacity-10 text-info">
                <i class="bi bi-building"></i>
            </div>
        </div>
    </div>

    <!-- Stat 3: Active Work Tasks -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-semibold text-uppercase">Active Tasks</div>
                <h3 class="fw-bold mb-0 text-dark mt-1">{{ $metrics['pending_tasks'] + $metrics['in_progress_tasks'] }}</h3>
                <small class="text-danger fw-semibold"><i class="bi bi-exclamation-triangle-fill me-1"></i>{{ $metrics['critical_tasks'] }} Critical Priority</small>
            </div>
            <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                <i class="bi bi-check2-square"></i>
            </div>
        </div>
    </div>

    <!-- Stat 4: Open Support Tickets -->
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-semibold text-uppercase">Open Tickets</div>
                <h3 class="fw-bold mb-0 text-dark mt-1">{{ $metrics['open_tickets'] }}</h3>
                <small class="text-success fw-semibold"><i class="bi bi-check2 me-1"></i>{{ $metrics['resolved_tickets'] }} Resolved</small>
            </div>
            <div class="stat-icon bg-danger bg-opacity-10 text-danger">
                <i class="bi bi-headset"></i>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row g-3 mb-4">
    <div class="col-lg-4">
        <div class="card h-100 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-bold"><i class="bi bi-pie-chart-fill text-primary me-2"></i>Task Status Distribution</span>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center" style="min-height: 260px;">
                <canvas id="taskStatusChart" style="max-height: 220px;"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-bold"><i class="bi bi-bar-chart-fill text-warning me-2"></i>Tasks by Priority</span>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center" style="min-height: 260px;">
                <canvas id="taskPriorityChart" style="max-height: 220px;"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-bold"><i class="bi bi-building text-info me-2"></i>Tickets by Department</span>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center" style="min-height: 260px;">
                <canvas id="deptTicketsChart" style="max-height: 220px;"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Critical Tasks & Recent Security Audit Logs -->
<div class="row g-3">
    <!-- Critical Tasks -->
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark"><i class="bi bi-exclamation-octagon-fill text-danger me-2"></i>Critical Action Items</span>
                <a href="{{ route('tasks.index', ['priority' => 'critical']) }}" class="btn btn-sm btn-outline-danger">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-muted">
                            <th>Task</th>
                            <th>Assignee</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($criticalTasks as $task)
                            <tr>
                                <td>
                                    <div class="fw-semibold text-dark">{{ Str::limit($task->title, 35) }}</div>
                                    <small class="text-muted">{{ $task->task_number }} • {{ $task->department?->code }}</small>
                                </td>
                                <td>
                                    <div class="small fw-medium">{{ $task->assignedUser?->name ?? 'Unassigned' }}</div>
                                </td>
                                <td>
                                    <span class="badge badge-status-{{ $task->status }} text-capitalize px-2 py-1">
                                        {{ str_replace('_', ' ', $task->status) }}
                                    </span>
                                </td>
                                <td>
                                    <a href="{{ route('tasks.show', $task) }}" class="btn btn-sm btn-light border">
                                        <i class="bi bi-arrow-right"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">
                                    <i class="bi bi-shield-check text-success fs-3 d-block mb-1"></i>
                                    No pending critical priority tasks!
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Recent Audit Logs -->
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark"><i class="bi bi-shield-lock-fill text-primary me-2"></i>Live Security Audit Stream</span>
                <a href="{{ route('audit.index') }}" class="btn btn-sm btn-outline-primary">Audit Explorer</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                    <thead class="table-light">
                        <tr class="small text-muted">
                            <th>Event</th>
                            <th>User</th>
                            <th>IP Address</th>
                            <th>Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentAuditLogs as $log)
                            <tr>
                                <td>
                                    <span class="badge bg-dark bg-opacity-75 text-white font-monospace">
                                        {{ $log->event }}
                                    </span>
                                </td>
                                <td>
                                    <span class="fw-medium text-dark">{{ $log->user?->name ?? 'Guest/System' }}</span>
                                </td>
                                <td class="font-monospace text-muted small">{{ $log->ip_address }}</td>
                                <td class="text-muted small">{{ $log->created_at->diffForHumans() }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-4 text-muted">No audit logs recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Chart 1: Task Status Distribution
        const ctxStatus = document.getElementById('taskStatusChart');
        if (ctxStatus) {
            new Chart(ctxStatus, {
                type: 'doughnut',
                data: {
                    labels: ['Pending', 'In Progress', 'Completed', 'Cancelled'],
                    datasets: [{
                        data: [
                            {{ $chartData['task_status']['pending'] }},
                            {{ $chartData['task_status']['in_progress'] }},
                            {{ $chartData['task_status']['completed'] }},
                            {{ $chartData['task_status']['cancelled'] }}
                        ],
                        backgroundColor: ['#f59e0b', '#0284c7', '#10b981', '#94a3b8'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 12, padding: 12, font: { family: 'Plus Jakarta Sans', size: 11 } } }
                    }
                }
            });
        }

        // Chart 2: Task Priority Distribution
        const ctxPriority = document.getElementById('taskPriorityChart');
        if (ctxPriority) {
            new Chart(ctxPriority, {
                type: 'bar',
                data: {
                    labels: ['Low', 'Medium', 'High', 'Critical'],
                    datasets: [{
                        label: 'Tasks',
                        data: [
                            {{ $chartData['task_priority']['low'] }},
                            {{ $chartData['task_priority']['medium'] }},
                            {{ $chartData['task_priority']['high'] }},
                            {{ $chartData['task_priority']['critical'] }}
                        ],
                        backgroundColor: ['#94a3b8', '#eab308', '#f97316', '#ef4444'],
                        borderRadius: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: { beginAtZero: true, ticks: { precision: 0 } }
                    },
                    plugins: {
                        legend: { display: false }
                    }
                }
            });
        }

        // Chart 3: Department Tickets
        const ctxDept = document.getElementById('deptTicketsChart');
        if (ctxDept) {
            const deptLabels = {!! json_encode($chartData['department_tickets']->pluck('name')) !!};
            const deptCounts = {!! json_encode($chartData['department_tickets']->pluck('count')) !!};

            new Chart(ctxDept, {
                type: 'bar',
                data: {
                    labels: deptLabels,
                    datasets: [{
                        label: 'Tickets',
                        data: deptCounts,
                        backgroundColor: '#6366f1',
                        borderRadius: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: { beginAtZero: true, ticks: { precision: 0 } }
                    },
                    plugins: {
                        legend: { display: false }
                    }
                }
            });
        }
    });
</script>
@endpush
