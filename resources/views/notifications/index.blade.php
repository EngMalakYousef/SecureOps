@extends('layouts.app')

@section('title', 'Notifications')
@section('page_title', 'Notifications')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">

        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">
                    <i class="bi bi-bell-fill text-primary me-2"></i>
                    Notifications
                    @if($unreadCount > 0)
                        <span class="badge bg-danger ms-1">{{ $unreadCount }}</span>
                    @endif
                </span>

                @if($unreadCount > 0)
                    <form method="POST" action="{{ route('notifications.markAllRead') }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-check2-all me-1"></i>Mark All as Read
                        </button>
                    </form>
                @endif
            </div>

            @if($notifications->isEmpty())
                <div class="card-body text-center py-5">
                    <i class="bi bi-bell-slash display-4 text-muted d-block mb-3"></i>
                    <p class="text-muted mb-0">You're all caught up — no notifications.</p>
                </div>
            @else
                <div class="list-group list-group-flush">
                    @foreach($notifications as $notification)
                        @php
                            $data = $notification->data;
                            $isUnread = is_null($notification->read_at);
                        @endphp
                        <div class="list-group-item list-group-item-action {{ $isUnread ? 'bg-primary bg-opacity-5 border-start border-primary border-3' : '' }} d-flex gap-3 py-3 px-4">
                            {{-- Icon --}}
                            <div class="flex-shrink-0 mt-1">
                                @php
                                    $type = $data['type'] ?? 'info';
                                    $icon = match($type) {
                                        'task'   => 'bi-check2-square text-success',
                                        'ticket' => 'bi-ticket-perforated text-primary',
                                        'user'   => 'bi-person-fill text-info',
                                        'alert'  => 'bi-exclamation-triangle-fill text-danger',
                                        default  => 'bi-bell-fill text-secondary',
                                    };
                                @endphp
                                <i class="bi {{ $icon }} fs-5"></i>
                            </div>

                            {{-- Content --}}
                            <div class="flex-grow-1">
                                <div class="fw-semibold text-dark small">
                                    {{ $data['title'] ?? 'Notification' }}
                                    @if($isUnread)
                                        <span class="badge bg-danger ms-1 fw-normal" style="font-size:.65rem">NEW</span>
                                    @endif
                                </div>
                                <div class="text-muted small mt-1">{{ $data['message'] ?? '' }}</div>

                                @if(isset($data['url']))
                                    <a href="{{ $data['url'] }}" class="small text-primary text-decoration-none mt-1 d-inline-block">
                                        View Details <i class="bi bi-arrow-right ms-1"></i>
                                    </a>
                                @endif

                                <div class="text-muted mt-1" style="font-size:.75rem">
                                    <i class="bi bi-clock me-1"></i>{{ $notification->created_at->diffForHumans() }}
                                    @if($notification->read_at)
                                        &middot; <i class="bi bi-eye me-1"></i>Read {{ $notification->read_at->diffForHumans() }}
                                    @endif
                                </div>
                            </div>

                            {{-- Mark read --}}
                            @if($isUnread)
                                <div class="flex-shrink-0">
                                    <form method="POST" action="{{ route('notifications.markRead', $notification->id) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-secondary"
                                                title="Mark as read">
                                            <i class="bi bi-check2"></i>
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>

                {{-- Pagination --}}
                @if($notifications->hasPages())
                    <div class="card-footer bg-white d-flex justify-content-between align-items-center">
                        <small class="text-muted">
                            Showing {{ $notifications->firstItem() }}–{{ $notifications->lastItem() }}
                            of {{ $notifications->total() }}
                        </small>
                        {{ $notifications->links() }}
                    </div>
                @endif
            @endif
        </div>

    </div>
</div>
@endsection
