@extends('layouts.app')

@section('title', 'Support Tickets')
@section('page_title', 'Support Ticket Center')

@section('content')
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('tickets.index') }}" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold text-dark">Search Ticket</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Number, subject, description..." value="{{ $filters['search'] ?? '' }}">
                </div>
            </div>

            <div class="col-md-2">
                <label class="form-label small fw-semibold text-dark">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    <option value="open" {{ ($filters['status'] ?? '') === 'open' ? 'selected' : '' }}>Open</option>
                    <option value="in_progress" {{ ($filters['status'] ?? '') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                    <option value="resolved" {{ ($filters['status'] ?? '') === 'resolved' ? 'selected' : '' }}>Resolved</option>
                    <option value="closed" {{ ($filters['status'] ?? '') === 'closed' ? 'selected' : '' }}>Closed</option>
                </select>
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
                <a href="{{ route('tickets.index') }}" class="btn btn-sm btn-light border"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-bold text-dark"><i class="bi bi-headset text-primary me-2"></i>Support Inquiries ({{ $tickets->total() }})</span>
        <a href="{{ route('tickets.create') }}" class="btn btn-sm btn-primary shadow-sm">
            <i class="bi bi-plus-lg me-1"></i> Open New Ticket
        </a>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr class="small text-muted">
                    <th>Ticket ID & Subject</th>
                    <th>Category</th>
                    <th>Requester</th>
                    <th>Assigned Agent</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tickets as $ticket)
                    <tr>
                        <td>
                            <div>
                                <a href="{{ route('tickets.show', $ticket) }}" class="fw-bold text-dark text-decoration-none">
                                    {{ $ticket->subject }}
                                </a>
                                <div class="text-xs text-muted font-monospace">
                                    {{ $ticket->ticket_number }} • {{ $ticket->department?->code }}
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ $ticket->category }}</span>
                        </td>
                        <td>
                            <div class="small fw-medium text-dark">{{ $ticket->creator?->name }}</div>
                            <div class="text-xs text-muted">{{ $ticket->created_at->diffForHumans() }}</div>
                        </td>
                        <td>
                            <div class="small text-dark">{{ $ticket->assignedAgent?->name ?? 'Unassigned' }}</div>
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
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('tickets.show', $ticket) }}" class="btn btn-light border" title="View Ticket">
                                    <i class="bi bi-eye"></i>
                                </a>

                                @can('update', $ticket)
                                    <a href="{{ route('tickets.edit', $ticket) }}" class="btn btn-light border" title="Manage Ticket">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                @endcan

                                @can('delete', $ticket)
                                    <form action="{{ route('tickets.destroy', $ticket) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this ticket?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-light border text-danger" title="Delete Ticket">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">No support tickets found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($tickets->hasPages())
        <div class="card-footer bg-white d-flex justify-content-end py-2">
            {{ $tickets->links() }}
        </div>
    @endif
</div>
@endsection
