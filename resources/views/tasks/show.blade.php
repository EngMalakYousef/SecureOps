@extends('layouts.app')

@section('title', 'Task - ' . $task->task_number)
@section('page_title', 'Task Details & Activity')

@section('content')
<div class="row g-4">
    <!-- Left Column: Task Overview, Description, Attachments -->
    <div class="col-lg-8">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <div>
                    <span class="badge bg-light text-dark border font-monospace me-2">{{ $task->task_number }}</span>
                    <span class="badge badge-priority-{{ $task->priority }} text-capitalize px-2 py-1">{{ $task->priority }} Priority</span>
                </div>
                <div>
                    <span class="badge badge-status-{{ $task->status }} text-capitalize px-3 py-1 fs-6">
                        {{ str_replace('_', ' ', $task->status) }}
                    </span>
                </div>
            </div>

            <div class="card-body p-4">
                <h4 class="fw-bold text-dark mb-3">{{ $task->title }}</h4>

                <div class="p-3 bg-light rounded border mb-4">
                    <h6 class="fw-semibold text-dark mb-2">Scope & Description:</h6>
                    <p class="mb-0 text-secondary" style="white-space: pre-line;">{{ $task->description }}</p>
                </div>

                <!-- Attached Files Section -->
                <div class="mb-3">
                    <h6 class="fw-semibold text-dark mb-2"><i class="bi bi-paperclip me-1 text-primary"></i> Task Attachments</h6>
                    @if($task->attachments->count() > 0)
                        <div class="row g-2">
                            @foreach($task->attachments as $attachment)
                                <div class="col-md-6">
                                    <div class="border rounded p-2 d-flex align-items-center justify-content-between bg-white shadow-xs">
                                        <div class="d-flex align-items-center overflow-hidden me-2">
                                            <i class="bi bi-file-earmark-text fs-4 text-primary me-2"></i>
                                            <div class="overflow-hidden">
                                                <div class="text-truncate small fw-semibold text-dark" title="{{ $attachment->original_name }}">
                                                    {{ $attachment->original_name }}
                                                </div>
                                                <div class="text-xs text-muted">{{ $attachment->formatted_size }} • Uploaded by {{ $attachment->uploader?->name }}</div>
                                            </div>
                                        </div>
                                        <div class="d-flex gap-1">
                                            <a href="{{ route('attachments.download', $attachment) }}" class="btn btn-sm btn-light border text-primary" title="Download securely">
                                                <i class="bi bi-download"></i>
                                            </a>
                                            @can('delete', $attachment)
                                                <form action="{{ route('attachments.destroy', $attachment) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this file?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-light border text-danger" title="Delete file">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            @endcan
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-muted small mb-0">No files attached to this task.</p>
                    @endif
                </div>
            </div>
        </div>

        <!-- Comments & Activity Section -->
        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark"><i class="bi bi-chat-left-text text-primary me-2"></i>Task Discussion & Activity ({{ $task->comments->count() }})</span>
            </div>

            <div class="card-body p-4">
                <!-- Post New Comment Form -->
                @can('addComment', $task)
                    <form method="POST" action="{{ route('tasks.comments.store', $task) }}" enctype="multipart/form-data" class="mb-4">
                        @csrf
                        <div class="mb-2">
                            <textarea name="comment" class="form-control @error('comment') is-invalid @enderror" rows="3" required placeholder="Write a status update, question, or note..."></textarea>
                            @error('comment')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-2">
                                <input type="file" name="attachment" id="comment_attachment" class="form-control form-control-sm" style="max-width: 250px;">
                                <label for="comment_attachment" class="small text-muted mb-0"><i class="bi bi-paperclip"></i> Attach File</label>
                            </div>
                            <button type="submit" class="btn btn-sm btn-primary shadow-sm px-3">
                                <i class="bi bi-send-fill me-1"></i> Post Comment
                            </button>
                        </div>
                    </form>
                    <hr class="my-4">
                @endcan

                <!-- Comments List -->
                <div class="comments-stream">
                    @forelse($task->comments as $comment)
                        <div class="d-flex gap-3 mb-3 p-3 bg-light rounded border">
                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold flex-shrink-0" style="width: 38px; height: 38px; font-size: 0.85rem;">
                                {{ strtoupper(substr($comment->user?->name ?? 'User', 0, 2)) }}
                            </div>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-bold text-dark small">{{ $comment->user?->name }}</span>
                                    <span class="text-xs text-muted">{{ $comment->created_at->diffForHumans() }}</span>
                                </div>
                                <div class="text-secondary small mb-2" style="white-space: pre-line;">{{ $comment->comment }}</div>

                                <!-- Comment Attachments -->
                                @if($comment->attachments->count() > 0)
                                    <div class="mt-2 pt-2 border-top">
                                        @foreach($comment->attachments as $att)
                                            <a href="{{ route('attachments.download', $att) }}" class="btn btn-sm btn-white border bg-white small text-primary text-decoration-none me-2 mb-1">
                                                <i class="bi bi-paperclip me-1"></i>{{ $att->original_name }} ({{ $att->formatted_size }})
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-center text-muted py-3">No comments posted yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column: Metadata & Status Update Control -->
    <div class="col-lg-4">
        <!-- Quick Status Update Card -->
        @can('updateStatus', $task)
            <div class="card shadow-sm mb-4 border-start border-4 border-primary">
                <div class="card-header bg-white">
                    <span class="fw-bold text-dark"><i class="bi bi-arrow-repeat text-primary me-2"></i>Update Task Status</span>
                </div>
                <div class="card-body p-3">
                    <form method="POST" action="{{ route('tasks.update-status', $task) }}">
                        @csrf
                        @method('PATCH')

                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-dark">Transition State</label>
                            <select name="status" class="form-select form-select-sm" required>
                                <option value="pending" {{ $task->status === 'pending' ? 'selected' : '' }}>Pending</option>
                                <option value="in_progress" {{ $task->status === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                                <option value="completed" {{ $task->status === 'completed' ? 'selected' : '' }}>Completed</option>
                                <option value="cancelled" {{ $task->status === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-dark">Reason / Note (Optional)</label>
                            <textarea name="comment" class="form-control form-control-sm" rows="2" placeholder="Brief note on status update..."></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary btn-sm w-100 shadow-sm">
                            <i class="bi bi-check2 me-1"></i> Update Status
                        </button>
                    </form>
                </div>
            </div>
        @endcan

        <!-- Task Metadata Info Card -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white">
                <span class="fw-bold text-dark"><i class="bi bi-info-circle text-info me-2"></i>Assignment Details</span>
            </div>
            <div class="card-body p-3 small">
                <div class="mb-2">
                    <span class="text-muted d-block">Department:</span>
                    <span class="fw-semibold text-dark">{{ $task->department?->name }} ({{ $task->department?->code }})</span>
                </div>
                <div class="mb-2">
                    <span class="text-muted d-block">Assigned To:</span>
                    <span class="fw-semibold text-dark">{{ $task->assignedUser?->name ?? 'Unassigned' }}</span>
                    <div class="text-xs text-muted">{{ $task->assignedUser?->email }}</div>
                </div>
                <div class="mb-2">
                    <span class="text-muted d-block">Created By:</span>
                    <span class="text-dark">{{ $task->creator?->name }}</span>
                </div>
                <div class="mb-2">
                    <span class="text-muted d-block">Target Due Date:</span>
                    <span class="text-dark">{{ $task->due_date ? $task->due_date->format('M d, Y') : 'No deadline' }}</span>
                </div>
                <div class="mb-2">
                    <span class="text-muted d-block">Created At:</span>
                    <span class="text-dark">{{ $task->created_at->format('M d, Y h:i A') }}</span>
                </div>
                @if($task->completed_at)
                    <div class="mb-2">
                        <span class="text-muted d-block">Completed On:</span>
                        <span class="text-success fw-semibold">{{ $task->completed_at->format('M d, Y h:i A') }}</span>
                    </div>
                @endif
            </div>

            @can('update', $task)
                <div class="card-footer bg-white p-3 d-flex gap-2">
                    <a href="{{ route('tasks.edit', $task) }}" class="btn btn-sm btn-outline-primary flex-grow-1">
                        <i class="bi bi-pencil me-1"></i> Edit Task
                    </a>
                </div>
            @endcan
        </div>
    </div>
</div>
@endsection
