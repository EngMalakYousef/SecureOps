@extends('layouts.app')

@section('title', 'Edit Ticket #' . $ticket->ticket_number)
@section('page_title', 'Edit Ticket')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">
                    <i class="bi bi-pencil-square text-warning me-2"></i>
                    Edit Ticket <span class="text-muted">#{{ $ticket->ticket_number }}</span>
                </span>
                <a href="{{ route('tickets.show', $ticket) }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Back to Ticket
                </a>
            </div>

            <div class="card-body p-4">
                {{-- Current ticket summary --}}
                <div class="alert alert-light border mb-4">
                    <div class="fw-semibold text-dark mb-1">{{ $ticket->subject }}</div>
                    <small class="text-muted">
                        Submitted by <strong>{{ $ticket->creator->name }}</strong>
                        &middot; {{ $ticket->created_at->diffForHumans() }}
                        &middot; Current Status: <span class="badge badge-status-{{ $ticket->status }}">{{ ucfirst(str_replace('_', ' ', $ticket->status)) }}</span>
                    </small>
                </div>

                <form method="POST" action="{{ route('tickets.update', $ticket) }}">
                    @csrf
                    @method('PUT')

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="status" class="form-label small fw-semibold text-dark">Status <span class="text-danger">*</span></label>
                            <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
                                @foreach(['open','in_progress','resolved','closed'] as $s)
                                    <option value="{{ $s }}" {{ old('status', $ticket->status) === $s ? 'selected' : '' }}>
                                        {{ ucfirst(str_replace('_', ' ', $s)) }}
                                    </option>
                                @endforeach
                            </select>
                            @error('status')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="priority" class="form-label small fw-semibold text-dark">Priority <span class="text-danger">*</span></label>
                            <select id="priority" name="priority" class="form-select @error('priority') is-invalid @enderror" required>
                                @foreach(['low','medium','high','critical'] as $p)
                                    <option value="{{ $p }}" {{ old('priority', $ticket->priority) === $p ? 'selected' : '' }}>
                                        {{ ucfirst($p) }}
                                    </option>
                                @endforeach
                            </select>
                            @error('priority')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="department_id" class="form-label small fw-semibold text-dark">Routing Department</label>
                            <select id="department_id" name="department_id" class="form-select @error('department_id') is-invalid @enderror">
                                <option value="">-- No Department --</option>
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}" {{ old('department_id', $ticket->department_id) == $dept->id ? 'selected' : '' }}>
                                        {{ $dept->name }} ({{ $dept->code }})
                                    </option>
                                @endforeach
                            </select>
                            @error('department_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="assigned_to" class="form-label small fw-semibold text-dark">Assigned Agent</label>
                            <select id="assigned_to" name="assigned_to" class="form-select @error('assigned_to') is-invalid @enderror">
                                <option value="">-- Unassigned --</option>
                                @foreach($assignableAgents as $agent)
                                    <option value="{{ $agent->id }}" {{ old('assigned_to', $ticket->assigned_to) == $agent->id ? 'selected' : '' }}>
                                        {{ $agent->name }} ({{ $agent->role->name ?? 'N/A' }})
                                    </option>
                                @endforeach
                            </select>
                            @error('assigned_to')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="category" class="form-label small fw-semibold text-dark">Category</label>
                        <select id="category" name="category" class="form-select @error('category') is-invalid @enderror">
                            @foreach($categories as $cat)
                                <option value="{{ $cat }}" {{ old('category', $ticket->category) === $cat ? 'selected' : '' }}>
                                    {{ $cat }}
                                </option>
                            @endforeach
                        </select>
                        @error('category')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-flex justify-content-between align-items-center">
                        <a href="{{ route('tickets.show', $ticket) }}" class="btn btn-outline-secondary">
                            <i class="bi bi-x-lg me-1"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-warning px-4 shadow-sm">
                            <i class="bi bi-check2-circle me-1"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
