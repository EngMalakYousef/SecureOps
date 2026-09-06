@extends('layouts.app')

@section('title', 'My Profile & Security')
@section('page_title', 'Account Profile & Security Center')

@section('content')
<div class="row g-4">
    <!-- Left Column: User Summary & Security Info -->
    <div class="col-lg-4">
        <div class="card shadow-sm text-center p-4">
            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold mx-auto mb-3" style="width: 72px; height: 72px; font-size: 1.75rem;">
                {{ strtoupper(substr($user->name, 0, 2)) }}
            </div>
            <h5 class="fw-bold mb-1 text-dark">{{ $user->name }}</h5>
            <div class="text-muted small mb-2">{{ $user->job_title ?? 'Employee' }}</div>
            <div class="d-flex justify-content-center gap-2 mb-3">
                <span class="badge bg-primary px-3 py-1">{{ $user->role?->name }}</span>
                <span class="badge bg-light text-dark border px-3 py-1">{{ $user->department?->name ?? 'No Department' }}</span>
            </div>

            <hr class="my-3">

            <div class="text-start small">
                <div class="mb-2">
                    <span class="text-muted d-block">Email Address:</span>
                    <span class="fw-semibold text-dark">{{ $user->email }}</span>
                </div>
                <div class="mb-2">
                    <span class="text-muted d-block">Contact Phone:</span>
                    <span class="fw-semibold text-dark">{{ $user->phone ?? 'Not provided' }}</span>
                </div>
                <div class="mb-2">
                    <span class="text-muted d-block">Account Status:</span>
                    <span class="badge bg-success bg-opacity-10 text-success fw-semibold text-capitalize">{{ $user->status }}</span>
                </div>
                <div class="mb-2">
                    <span class="text-muted d-block">Last Authenticated:</span>
                    <span class="text-dark">{{ $user->last_login_at ? $user->last_login_at->format('M d, Y h:i A') : 'First session' }}</span>
                </div>
                <div>
                    <span class="text-muted d-block">Last Login IP:</span>
                    <span class="font-monospace text-muted">{{ $user->last_login_ip ?? '127.0.0.1' }}</span>
                </div>
            </div>
        </div>

        <!-- Security Card -->
        <div class="card shadow-sm border-start border-4 border-success p-3">
            <div class="d-flex align-items-center">
                <i class="bi bi-shield-check text-success fs-3 me-3"></i>
                <div>
                    <h6 class="fw-bold mb-0 text-dark">Security Policy Compliant</h6>
                    <small class="text-muted">Argon2id/Bcrypt password hashing, active session verification, and audit logging are enabled for your account.</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column: Profile Edit & Password Change Forms -->
    <div class="col-lg-8">
        <!-- Edit Profile Details -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white">
                <span class="fw-bold text-dark"><i class="bi bi-person-gear text-primary me-2"></i>Update Personal Information</span>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf
                    @method('PUT')

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label small fw-semibold text-dark">Full Name</label>
                            <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $user->name) }}" required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="email" class="form-label small fw-semibold text-dark">Corporate Email</label>
                            <input type="email" id="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $user->email) }}" required>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="job_title" class="form-label small fw-semibold text-dark">Job Title</label>
                            <input type="text" id="job_title" name="job_title" class="form-control @error('job_title') is-invalid @enderror" value="{{ old('job_title', $user->job_title) }}" placeholder="e.g. Senior Software Engineer">
                            @error('job_title')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="phone" class="form-label small fw-semibold text-dark">Phone Number</label>
                            <input type="text" id="phone" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $user->phone) }}" placeholder="+1 (555) 000-0000">
                            @error('phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mt-4 text-end">
                        <button type="submit" class="btn btn-primary px-4 shadow-sm">
                            <i class="bi bi-check2 me-1"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Change Password -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white">
                <span class="fw-bold text-dark"><i class="bi bi-key-fill text-warning me-2"></i>Change Security Password</span>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="{{ route('profile.password') }}">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="current_password" class="form-label small fw-semibold text-dark">Current Password</label>
                        <input type="password" id="current_password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" required placeholder="Enter current password">
                        @error('current_password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="password" class="form-label small fw-semibold text-dark">New Password</label>
                            <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" required placeholder="Min. 8 chars, mixed case, numbers & symbols">
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="password_confirmation" class="form-label small fw-semibold text-dark">Confirm New Password</label>
                            <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required placeholder="Repeat new password">
                        </div>
                    </div>

                    <div class="text-end">
                        <button type="submit" class="btn btn-warning px-4 shadow-sm text-dark fw-semibold">
                            <i class="bi bi-shield-lock me-1"></i> Update Password
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- My Recent Activity Stream -->
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <span class="fw-bold text-dark"><i class="bi bi-activity text-info me-2"></i>My Recent Security & Audit Events</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                    <thead class="table-light">
                        <tr class="small text-muted">
                            <th>Event</th>
                            <th>IP Address</th>
                            <th>Timestamp</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentActivity as $act)
                            <tr>
                                <td>
                                    <span class="badge bg-light text-dark border font-monospace">{{ $act->event }}</span>
                                </td>
                                <td class="font-monospace text-muted small">{{ $act->ip_address }}</td>
                                <td class="text-muted small">{{ $act->created_at->format('M d, Y h:i A') }} ({{ $act->created_at->diffForHumans() }})</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center py-4 text-muted">No recent activity logged.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
