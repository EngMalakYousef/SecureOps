@extends('layouts.app')

@section('title', 'Ticket #' . $ticket->ticket_number)
@section('page_title', 'Support Ticket')

@section('content')
<div class="row g-4">
    {{-- ── Main thread column ─────────────────────────────────────────── --}}
    <div class="col-lg-8">

        {{-- Ticket header card --}}
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-start flex-wrap gap-2">
                <div>
                    <h5 class="mb-1 text-dark">{{ $ticket->subject }}</h5>
                    <small class="text-muted">
                        <i class="bi bi-hash"></i>{{ $ticket->ticket_number }}
                        &middot; <i class="bi bi-tag"></i> {{ $ticket->category }}
                        &middot; Opened {{ $ticket->created_at->diffForHumans() }}
                    </small>
                </div>
                <div class="d-flex gap-2 align-items-center">
                    <span class="badge badge-priority-{{ $ticket->priority }} px-2 py-1">
                        <i class="bi bi-exclamation-circle me-1"></i>{{ ucfirst($ticket->priority) }}
                    </span>
                    <span class="badge badge-status-{{ $ticket->status }} px-2 py-1">
                        {{ ucfirst(str_replace('_', ' ', $ticket->status)) }}
                    </span>
                    @can('update', $ticket)
                        <a href="{{ route('tickets.edit', $ticket) }}" class="btn btn-sm btn-outline-warning">
                            <i class="bi bi-pencil me-1"></i>Edit
                        </a>
                    @endcan
                </div>
            </div>

            {{-- Original message --}}
            <div class="card-body">
                <div class="d-flex gap-3">
                    <div class="flex-shrink-0">
                        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold"
                             style="width:42px;height:42px;font-size:.9rem">
                            {{ strtoupper(substr($ticket->creator->name, 0, 1)) }}
                        </div>
                    </div>
                    <div class="flex-grow-1">
                        <div class="fw-semibold text-dark">{{ $ticket->creator->name }}
                            <span class="badge bg-secondary ms-1 fw-normal" style="font-size:.7rem">
                                {{ $ticket->creator->role->name ?? 'User' }}
                            </span>
                        </div>
                        <small class="text-muted">{{ $ticket->created_at->format('M d, Y \a\t H:i') }}</small>
                        <div class="mt-2 text-secondary" style="white-space:pre-wrap">{{ $ticket->description }}</div>

                        {{-- Attachments on original ticket --}}
                        @if($ticket->attachments->count())
                            <div class="mt-3 d-flex flex-wrap gap-2">
                                @foreach($ticket->attachments as $att)
                                    <a href="{{ route('attachments.download', $att) }}"
                                       class="btn btn-sm btn-outline-secondary"
                                       target="_blank">
                                        <i class="bi bi-paperclip me-1"></i>{{ $att->original_filename }}
                                        <span class="text-muted ms-1" style="font-size:.75rem">
                                            ({{ number_format($att->size / 1024, 1) }} KB)
                                        </span>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Replies / Thread --}}
        @if($replies->count())
            <div class="mb-4">
                @foreach($replies as $reply)
                    @php
                        $isInternal = $reply->is_internal_note ?? false;
                        $isOwn = $reply->user_id === auth()->id();
                    @endphp
                    <div class="card shadow-sm mb-3 {{ $isInternal ? 'border-warning' : '' }}">
                        @if($isInternal)
                            <div class="card-header bg-warning bg-opacity-10 border-warning py-1 px-3">
                                <small class="text-warning fw-semibold">
                                    <i class="bi bi-lock-fill me-1"></i>Internal Note — Visible to Staff Only
                                </small>
                            </div>
                        @endif
                        <div class="card-body">
                            <div class="d-flex gap-3">
                                <div class="flex-shrink-0">
                                    <div class="rounded-circle {{ $isOwn ? 'bg-success' : 'bg-secondary' }} text-white d-flex align-items-center justify-content-center fw-bold"
                                         style="width:38px;height:38px;font-size:.85rem">
                                        {{ strtoupper(substr($reply->user->name, 0, 1)) }}
                                    </div>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="fw-semibold text-dark">
                                        {{ $reply->user->name }}
                                        <span class="badge bg-light text-dark ms-1 fw-normal" style="font-size:.7rem">
                                            {{ $reply->user->role->name ?? 'User' }}
                                        </span>
                                        @if($isOwn)
                                            <span class="badge bg-success ms-1 fw-normal" style="font-size:.7rem">You</span>
                                        @endif
                                    </div>
                                    <small class="text-muted">{{ $reply->created_at->format('M d, Y \a\t H:i') }}</small>
                                    <div class="mt-2 text-secondary" style="white-space:pre-wrap">{{ $reply->message }}</div>

                                    {{-- Reply attachments --}}
                                    @if($reply->attachments->count())
                                        <div class="mt-2 d-flex flex-wrap gap-2">
                                            @foreach($reply->attachments as $att)
                                                <a href="{{ route('attachments.download', $att) }}"
                                                   class="btn btn-sm btn-outline-secondary"
                                                   target="_blank">
                                                    <i class="bi bi-paperclip me-1"></i>{{ $att->original_filename }}
                                                </a>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- Reply form --}}
        @if(in_array($ticket->status, ['open','in_progress']))
            <div class="card shadow-sm">
                <div class="card-header bg-white fw-bold text-dark">
                    <i class="bi bi-chat-text me-2 text-primary"></i>Post Reply
                </div>
                <div class="card-body">
                    <form method="POST"
                          action="{{ route('tickets.replies.store', $ticket) }}"
                          enctype="multipart/form-data">
                        @csrf

                        <div class="mb-3">
                            <label for="message" class="form-label small fw-semibold text-dark">
                                Message <span class="text-danger">*</span>
                            </label>
                            <textarea id="message" name="message"
                                      class="form-control @error('message') is-invalid @enderror"
                                      rows="4"
                                      placeholder="Type your reply..."
                                      required>{{ old('message') }}</textarea>
                            @error('message')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        @can('addInternalNote', $ticket)
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox"
                                       id="is_internal" name="is_internal"
                                       value="1" {{ old('is_internal') ? 'checked' : '' }}>
                                <label class="form-check-label small text-warning fw-semibold" for="is_internal">
                                    <i class="bi bi-lock-fill me-1"></i>Mark as Internal Note (hidden from requester)
                                </label>
                            </div>
                        @endcan

                        <div class="mb-3">
                            <label for="attachment" class="form-label small fw-semibold text-dark">
                                Attachment (Optional)
                            </label>
                            <input type="file" id="attachment" name="attachment"
                                   class="form-control @error('attachment') is-invalid @enderror">
                            <small class="text-muted">Max 10MB — PDF, DOCX, PNG, JPG, TXT, ZIP</small>
                            @error('attachment')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="text-end">
                            <button type="submit" class="btn btn-primary px-4 shadow-sm">
                                <i class="bi bi-send me-1"></i>Submit Reply
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @else
            <div class="alert alert-secondary d-flex align-items-center gap-2">
                <i class="bi bi-lock-fill"></i>
                This ticket is <strong>{{ ucfirst($ticket->status) }}</strong> — no further replies can be added.
                @can('update', $ticket)
                    <a href="{{ route('tickets.edit', $ticket) }}" class="ms-auto btn btn-sm btn-outline-warning">
                        Re-open Ticket
                    </a>
                @endcan
            </div>
        @endif
    </div>

    {{-- ── Sidebar ───────────────────────────────────────────────────── --}}
    <div class="col-lg-4">

        {{-- Ticket Details --}}
        <div class="card shadow-sm mb-3">
            <div class="card-header bg-white fw-bold text-dark py-2">
                <i class="bi bi-info-circle me-2 text-primary"></i>Ticket Details
            </div>
            <div class="card-body p-0">
                <table class="table table-sm table-borderless mb-0 small">
                    <tr>
                        <td class="text-muted ps-3 py-2">Status</td>
                        <td class="pe-3 py-2">
                            <span class="badge badge-status-{{ $ticket->status }}">
                                {{ ucfirst(str_replace('_', ' ', $ticket->status)) }}
                            </span>
                        </td>
                    </tr>
                    <tr class="border-top">
                        <td class="text-muted ps-3 py-2">Priority</td>
                        <td class="pe-3 py-2">
                            <span class="badge badge-priority-{{ $ticket->priority }}">
                                {{ ucfirst($ticket->priority) }}
                            </span>
                        </td>
                    </tr>
                    <tr class="border-top">
                        <td class="text-muted ps-3 py-2">Category</td>
                        <td class="pe-3 py-2">{{ $ticket->category }}</td>
                    </tr>
                    <tr class="border-top">
                        <td class="text-muted ps-3 py-2">Department</td>
                        <td class="pe-3 py-2">{{ $ticket->department->name ?? '—' }}</td>
                    </tr>
                    <tr class="border-top">
                        <td class="text-muted ps-3 py-2">Assigned To</td>
                        <td class="pe-3 py-2">{{ $ticket->assignedAgent->name ?? 'Unassigned' }}</td>
                    </tr>
                    <tr class="border-top">
                        <td class="text-muted ps-3 py-2">Opened</td>
                        <td class="pe-3 py-2">{{ $ticket->created_at->format('M d, Y') }}</td>
                    </tr>
                    @if($ticket->resolved_at)
                        <tr class="border-top">
                            <td class="text-muted ps-3 py-2">Resolved</td>
                            <td class="pe-3 py-2">{{ $ticket->resolved_at->format('M d, Y') }}</td>
                        </tr>
                    @endif
                </table>
            </div>
        </div>

        {{-- Assignment panel (admin/manager only) --}}
        @can('update', $ticket)
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-white fw-bold text-dark py-2">
                    <i class="bi bi-person-check me-2 text-success"></i>Quick Assignment
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('tickets.update', $ticket) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="priority" value="{{ $ticket->priority }}">
                        <input type="hidden" name="category" value="{{ $ticket->category }}">

                        <div class="mb-3">
                            <label for="q_status" class="form-label small fw-semibold text-dark">Status</label>
                            <select name="status" id="q_status" class="form-select form-select-sm">
                                @foreach(['open','in_progress','resolved','closed'] as $s)
                                    <option value="{{ $s }}" {{ $ticket->status === $s ? 'selected' : '' }}>
                                        {{ ucfirst(str_replace('_', ' ', $s)) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="q_assigned" class="form-label small fw-semibold text-dark">Agent</label>
                            <select name="assigned_to" id="q_assigned" class="form-select form-select-sm">
                                <option value="">-- Unassigned --</option>
                                @foreach($assignableAgents as $agent)
                                    <option value="{{ $agent->id }}" {{ $ticket->assigned_to == $agent->id ? 'selected' : '' }}>
                                        {{ $agent->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <button type="submit" class="btn btn-sm btn-success w-100">
                            <i class="bi bi-check2 me-1"></i>Update Assignment
                        </button>
                    </form>
                </div>
            </div>
        @endcan

        {{-- Delete (admin only) --}}
        @can('delete', $ticket)
            <div class="card shadow-sm border-danger">
                <div class="card-body p-3">
                    <p class="small text-muted mb-2">Permanently delete this ticket and all its replies.</p>
                    <form method="POST" action="{{ route('tickets.destroy', $ticket) }}"
                          onsubmit="return confirm('Delete ticket #{{ $ticket->ticket_number }}? This cannot be undone.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger w-100">
                            <i class="bi bi-trash me-1"></i>Delete Ticket
                        </button>
                    </form>
                </div>
            </div>
        @endcan
    </div>
</div>
@endsection
