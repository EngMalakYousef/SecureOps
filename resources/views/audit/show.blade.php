@extends('layouts.app')

@section('title', 'Audit Log #' . $log->id)
@section('page_title', 'Audit Log Detail')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">

        <div class="mb-3">
            <a href="{{ route('audit.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>Back to Audit Logs
            </a>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">
                    <i class="bi bi-journal-check text-primary me-2"></i>
                    Audit Entry &mdash; <span class="text-primary">{{ $log->event }}</span>
                </span>
                <small class="text-muted">
                    {{ $log->created_at->format('D, M d Y \a\t H:i:s T') }}
                </small>
            </div>

            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-3 h-100">
                            <div class="small fw-semibold text-muted text-uppercase mb-2 tracking-wide">
                                <i class="bi bi-person-circle me-1"></i>Actor
                            </div>
                            @if($log->user)
                                <div class="fw-bold text-dark">{{ $log->user->name }}</div>
                                <div class="text-muted small">{{ $log->user->email }}</div>
                                <div class="mt-1">
                                    <span class="badge bg-secondary fw-normal">{{ $log->user->role->name ?? 'N/A' }}</span>
                                </div>
                                <div class="mt-2">
                                    <a href="{{ route('users.show', $log->user) }}" class="btn btn-xs btn-outline-primary"
                                       style="font-size:.75rem;padding:.2rem .6rem">
                                        View User Profile
                                    </a>
                                </div>
                            @else
                                <div class="text-muted fst-italic">Guest / Unauthenticated</div>
                            @endif
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded-3 h-100">
                            <div class="small fw-semibold text-muted text-uppercase mb-2">
                                <i class="bi bi-hdd-network me-1"></i>Request Context
                            </div>
                            <table class="table table-sm table-borderless mb-0 small">
                                <tr>
                                    <td class="text-muted pe-3" style="width:90px">IP Address</td>
                                    <td class="font-monospace fw-semibold text-dark">{{ $log->ip_address ?? '—' }}</td>
                                </tr>
                                <tr>
                                    <td class="text-muted">Method</td>
                                    <td>
                                        @if($log->method)
                                            <span class="badge bg-dark">{{ $log->method }}</span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-muted">URL</td>
                                    <td class="text-break font-monospace text-secondary" style="font-size:.8rem">
                                        {{ $log->url ?? '—' }}
                                    </td>
                                </tr>
                                <tr>
                                    <td class="text-muted">User Agent</td>
                                    <td class="text-secondary" style="font-size:.75rem;word-break:break-all">
                                        {{ $log->user_agent ?? '—' }}
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    @if($log->auditable_type || $log->auditable_id)
                        <div class="col-12">
                            <div class="p-3 bg-light rounded-3">
                                <div class="small fw-semibold text-muted text-uppercase mb-2">
                                    <i class="bi bi-box me-1"></i>Affected Model
                                </div>
                                <span class="badge bg-primary me-2">{{ class_basename($log->auditable_type ?? '') }}</span>
                                <span class="text-muted small">ID: <strong class="text-dark">{{ $log->auditable_id ?? '—' }}</strong></span>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Old vs New Values --}}
        @if($log->old_values || $log->new_values)
            <div class="row g-4">
                <div class="col-md-6">
                    <div class="card shadow-sm h-100 border-secondary">
                        <div class="card-header bg-secondary bg-opacity-10 fw-bold text-secondary py-2">
                            <i class="bi bi-dash-circle me-2"></i>Before (Old Values)
                        </div>
                        <div class="card-body p-0">
                            @if($log->old_values)
                                <pre class="m-0 p-3 rounded-bottom small text-dark" style="background:#f8f9fa;overflow-x:auto;white-space:pre-wrap">{{ json_encode($log->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                            @else
                                <p class="text-muted small p-3 mb-0 fst-italic">No previous values recorded.</p>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card shadow-sm h-100 border-success">
                        <div class="card-header bg-success bg-opacity-10 fw-bold text-success py-2">
                            <i class="bi bi-plus-circle me-2"></i>After (New Values)
                        </div>
                        <div class="card-body p-0">
                            @if($log->new_values)
                                <pre class="m-0 p-3 rounded-bottom small text-dark" style="background:#f8f9fa;overflow-x:auto;white-space:pre-wrap">{{ json_encode($log->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                            @else
                                <p class="text-muted small p-3 mb-0 fst-italic">No new values recorded.</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @else
            <div class="alert alert-light border text-muted small">
                <i class="bi bi-info-circle me-2"></i>No value changes were recorded for this audit event.
            </div>
        @endif

    </div>
</div>
@endsection
