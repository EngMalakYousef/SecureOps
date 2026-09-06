@extends('layouts.auth')

@section('title', 'Register Employee Account')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8 col-lg-7 col-xl-6">
        <div class="auth-card mx-auto">
            <div class="auth-header">
                <div class="auth-brand mb-2">
                    <i class="bi bi-shield-lock-fill text-primary"></i>
                    <span>SecureOps</span>
                </div>
                <p class="text-muted small mb-0">Create New Organization Member Account</p>
            </div>

            <div class="auth-body">
                @include('partials.alerts')

                <form method="POST" action="{{ route('register.submit') }}">
                    @csrf

                    <div class="mb-3">
                        <label for="name" class="form-label fw-semibold text-dark small">Full Name</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted"><i class="bi bi-person"></i></span>
                            <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required autofocus placeholder="John Doe">
                        </div>
                        @error('name')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold text-dark small">Corporate Email Address</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted"><i class="bi bi-envelope"></i></span>
                            <input type="email" id="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" required placeholder="johndoe@secureops.local">
                        </div>
                        @error('email')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="department_id" class="form-label fw-semibold text-dark small">Assigned Department</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted"><i class="bi bi-building"></i></span>
                            <select id="department_id" name="department_id" class="form-select @error('department_id') is-invalid @enderror" required>
                                <option value="">-- Select Department --</option>
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}" {{ old('department_id') == $dept->id ? 'selected' : '' }}>
                                        {{ $dept->name }} ({{ $dept->code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @error('department_id')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label fw-semibold text-dark small">Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-lock"></i></span>
                                <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" required placeholder="Min. 8 characters">
                            </div>
                            @error('password')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="password_confirmation" class="form-label fw-semibold text-dark small">Confirm Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-lock-fill"></i></span>
                                <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required placeholder="Re-type password">
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="card bg-light border-0 p-2" style="font-size: 0.75rem;">
                            <span class="fw-semibold text-dark mb-1"><i class="bi bi-shield-check text-success me-1"></i> Security Policy Requirements:</span>
                            <span class="text-muted">Password must be at least 8 characters long, containing uppercase, lowercase, numbers, and symbols.</span>
                        </div>
                    </div>

                    <div class="mb-4 form-check">
                        <input type="checkbox" class="form-check-input @error('terms') is-invalid @enderror" id="terms" name="terms" value="1" required {{ old('terms') ? 'checked' : '' }}>
                        <label class="form-check-label small text-muted" for="terms">
                            I agree to the <a href="#" class="text-decoration-none">Acceptable Use Policy</a> and Security Standards.
                        </label>
                        @error('terms')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-primary w-100 mb-3 shadow-sm">
                        <i class="bi bi-person-check me-1"></i> Register Account
                    </button>

                    <div class="text-center">
                        <p class="small text-muted mb-0">Already registered? <a href="{{ route('login') }}" class="text-decoration-none fw-semibold">Sign in here</a></p>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
