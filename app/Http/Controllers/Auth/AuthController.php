<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\PasswordUpdateRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'))
            ->with('success', 'Welcome back, ' . Auth::user()->name . '!');
    }

    public function showRegister(): View
    {
        $departments = Department::where('status', 'active')->orderBy('name')->get();
        return view('auth.register', compact('departments'));
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $employeeRole = Role::where('slug', 'employee')->first();

        $user = User::create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'password' => Hash::make($request->validated('password')),
            'role_id' => $employeeRole->id,
            'department_id' => $request->validated('department_id'),
            'status' => 'active',
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
            'email_verified_at' => now(),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        AuditLogService::log(
            'auth.registered',
            $user,
            null,
            ['name' => $user->name, 'email' => $user->email, 'department_id' => $user->department_id]
        );

        return redirect()->route('dashboard')
            ->with('success', 'Account registered successfully! Welcome to SecureOps.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if ($user) {
            AuditLogService::log(
                'auth.logout',
                $user,
                null,
                ['email' => $user->email]
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('info', 'You have been securely signed out.');
    }
}
