<?php

namespace App\Http\Requests\Auth;

use App\Services\AuditLogService;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'remember' => ['nullable', 'boolean'],
        ];
    }

    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $credentials = $this->only('email', 'password');
        $remember = $this->boolean('remember');

        if (!Auth::attempt(array_merge($credentials, ['status' => 'active']), $remember)) {
            RateLimiter::hit($this->throttleKey(), 60);

            AuditLogService::log(
                'auth.failed_login',
                null,
                null,
                ['email' => $this->input('email')],
                ['attempts' => RateLimiter::attempts($this->throttleKey())]
            );

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());

        $user = Auth::user();
        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => $this->ip(),
        ]);

        AuditLogService::log(
            'auth.login',
            $user,
            null,
            ['email' => $user->email, 'role' => $user->role?->name]
        );
    }

    public function ensureIsNotRateLimited(): void
    {
        if (!RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        AuditLogService::log(
            'auth.login_rate_limited',
            null,
            null,
            ['email' => $this->input('email'), 'lockout_seconds' => $seconds]
        );

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->input('email')) . '|' . $this->ip());
    }
}
