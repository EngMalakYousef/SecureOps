@extends('layouts.app')

@section('title', 'Audit Logs')
@section('page_title', 'Audit Trail')

@section('content')
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="fw-bold text-dark">
            <i class="bi bi-journal-text text-primary me-2"></i>System Audit Logs
        </span>
        <span class="text-muted small">{{ $auditLogs->total() }} entries found</span>
    </div>

    {{-- Filters --}}
    <div class="card-body border-bottom bg-light py-3">
        <form method="GET" action="{{ route('audit.index') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-dark mb-1">Search</label>
                <input type="text" name="search" class="form-control form-control-sm"
                       value="{{ request('search') }}" placeholder="User, IP, URL...">
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold text-dark mb-1">Event</label>
                <select name="event" class="form-select form-select-sm">
                    <option value="">All Events</option>
                     @foreach($eventTypes as $event)
                        <option value="{{ $event }}" {{ request('event') === $event ? 'selected' : '' }}>
                            {{ $event }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold text-dark mb-1">User</label>
                <select name="user_id" class="form-select form-select-sm">
                    <option value="">All Users</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>
                            {{ $u->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold text-dark mb-1">From</label>
                <input type="date" name="date_from" class="form-control form-control-sm"
                       value="{{ request('date_from') }}">
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold text-dark mb-1">To</label>
                <input type="date" name="date_to" class="form-control form-control-sm"
                       value="{{ request('date_to') }}">
            </div>

            <div class="col-md-1 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary w-100">
                    <i class="bi bi-search"></i>
                </button>
                <a href="{{ route('audit.index') }}" class="btn btn-sm btn-outline-secondary w-100">
                    <i class="bi bi-x-lg"></i>
                </a>
            </div>
        </form>
    </div>

    {{-- Table --}}
    <div class="card-body p-0">
        @if($auditLogs->isEmpty())
            <div class="text-center py-5 text-muted">
                <i class="bi bi-journal-x display-5 d-block mb-3"></i>
                No audit log entries match your criteria.
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover table-sm mb-0 align-middle">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3" style="width:160px">Timestamp</th>
                            <th>Event</th>
                            <th>User</th>
                            <th>Model</th>
                            <th>IP Address</th>
                            <th>URL</th>
                            <th class="pe-3 text-end" style="width:80px">Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($auditLogs as $log)
                            @php
                                $eventColor = match(true) {
                                    str_contains($log->event, 'login') => 'text-success',
                                    str_contains($log->event, 'logout') => 'text-secondary',
                                    str_contains($log->event, 'fail') || str_contains($log->event, 'unauthori') => 'text-danger',
                                    str_contains($log->event, 'delete') || str_contains($log->event, 'destroy') => 'text-warning',
                                    str_contains($log->event, 'create') || str_contains($log->event, 'register') => 'text-primary',
                                    default => 'text-dark'
                                };
                            @endphp
                            <tr>
                                <td class="ps-3 text-muted small" style="white-space:nowrap">
                                    {{ $log->created_at->format('M d, Y H:i:s') }}
                                </td>
                                <td>
                                    <span class="fw-semibold small {{ $eventColor }}">{{ $log->event }}</span>
                                </td>
                                <td class="small">
                                    @if($log->user)
                                        <a href="{{ route('users.show', $log->user) }}" class="text-decoration-none text-dark">
                                            {{ $log->user->name }}
                                        </a>
                                        <div class="text-muted" style="font-size:.75rem">{{ $log->user->email }}</div>
                                    @else
                                        <span class="text-muted fst-italic">Guest / System</span>
                                    @endif
                                </td>
                                <td class="small text-muted">
                                    @if($log->auditable_type)
                                        {{ class_basename($log->auditable_type) }}
                                        @if($log->auditable_id)
                                            <span class="text-dark">#{{ $log->auditable_id }}</span>
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="small font-monospace text-muted">{{ $log->ip_address ?? '—' }}</td>
                                <td class="small text-muted" style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                                    {{ $log->url ?? '—' }}
                                </td>
                                <td class="pe-3 text-end">
                                    <a href="{{ route('audit.show', $log) }}"
                                       class="btn btn-xs btn-outline-primary"
                                       style="font-size:.75rem;padding:.2rem .5rem">
                                        View
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            @if($auditLogs->hasPages())
                <div class="px-3 py-3 border-top d-flex justify-content-between align-items-center">
                    <small class="text-muted">
                        Showing {{ $auditLogs->firstItem() }}–{{ $auditLogs->lastItem() }} of {{ $auditLogs->total() }} entries
                    </small>
                    {{ $auditLogs->withQueryString()->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
