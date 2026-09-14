@extends('layouts.auth')

@section('title', 'Sign In')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-sm-10 col-md-8 col-lg-6 col-xl-5">
        <div class="auth-card mx-auto">
            <div class="auth-header">
                <div class="auth-logo-badge">
                    <i class="bi bi-shield-lock-fill"></i>
                </div>
                <h1 class="auth-brand">SecureOps</h1>
                <p class="auth-subtitle">Secure Organization Management System</p>
                <div>
                    <span class="security-badge">
                        <span class="security-status-dot"></span>
                        <i class="bi bi-shield-check"></i> Enterprise RBAC &amp; Audit Enabled
                    </span>
                </div>
            </div>

            <div class="auth-body">
                @include('partials.alerts')

                <form method="POST" action="{{ route('login.submit') }}">
                    @csrf

                    <div class="mb-3">
                        <label for="email" class="form-label">Corporate Email Address</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                            <input type="email" id="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', 'admin@secureops.local') }}" required autofocus placeholder="name@company.com">
                        </div>
                        @error('email')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label for="password" class="form-label mb-0">Password</label>
                        </div>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" required placeholder="••••••••••••" value="SecureOps@2026!Admin">
                            <button class="btn btn-toggle-pwd" type="button" id="togglePassword" aria-label="Toggle password visibility">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        @error('password')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <div class="form-check d-flex align-items-center">
                            <input type="checkbox" class="form-check-input me-2" id="remember" name="remember" value="1">
                            <label class="form-check-label" for="remember">Remember this trusted browser session</label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 mb-3 shadow-sm">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Sign In to Workstation
                    </button>

                    <div class="text-center pt-1">
                        <p class="small text-muted mb-0">Don't have an account? <a href="{{ route('register') }}" class="text-decoration-none fw-semibold">Register as new employee</a></p>
                    </div>
                </form>
            </div>

            <!-- Demo Credentials Quick Selector Card -->
            <div class="auth-demo-footer">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="fw-bold text-uppercase text-secondary" style="font-size: 0.72rem; letter-spacing: 0.04em;">
                        <i class="bi bi-key-fill text-warning me-1"></i> Quick Demo Roles
                    </span>
                    <small class="text-muted" style="font-size: 0.7rem;">Click to auto-fill</small>
                </div>
                <div class="demo-roles-grid">
                    <button type="button" class="btn btn-demo-role" onclick="fillCredentials('admin@secureops.local', 'SecureOps@2026!Admin')">
                        <i class="bi bi-shield-fill text-danger me-1"></i> Admin
                    </button>
                    <button type="button" class="btn btn-demo-role" onclick="fillCredentials('it.manager@secureops.local', 'SecureOps@2026!Manager')">
                        <i class="bi bi-person-gear text-primary me-1"></i> Manager
                    </button>
                    <button type="button" class="btn btn-demo-role" onclick="fillCredentials('alex.dev@secureops.local', 'SecureOps@2026!Pass')">
                        <i class="bi bi-person-badge text-success me-1"></i> Employee
                    </button>
                </div>
            </div>
        </div>

        <div class="auth-footer-trust">
            <span>
                <i class="bi bi-shield-lock-fill text-primary opacity-75"></i> 256-bit Encrypted Session &bull; Automated Access Auditing Active
            </span>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function fillCredentials(email, password) {
        document.getElementById('email').value = email;
        document.getElementById('password').value = password;
    }

    document.getElementById('togglePassword')?.addEventListener('click', function() {
        const passInput = document.getElementById('password');
        const icon = this.querySelector('i');
        if (passInput.type === 'password') {
            passInput.type = 'text';
            icon.classList.replace('bi-eye', 'bi-eye-slash');
        } else {
            passInput.type = 'password';
            icon.classList.replace('bi-eye-slash', 'bi-eye');
        }
    });
</script>
@endpush
