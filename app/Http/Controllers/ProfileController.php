<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\PasswordUpdateRequest;
use App\Http\Requests\User\UpdateProfileRequest;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(): View
    {
        $user = Auth::user()->load(['role', 'department', 'managedDepartment']);
        $recentActivity = $user->auditLogs()->latest('created_at')->take(10)->get();

        return view('profile.show', compact('user', 'recentActivity'));
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = Auth::user();
        $oldValues = $user->only(['name', 'email', 'job_title', 'phone']);

        $user->update($request->validated());

        AuditLogService::log(
            'profile.updated',
            $user,
            $oldValues,
            $user->only(['name', 'email', 'job_title', 'phone'])
        );

        return redirect()->route('profile.show')
            ->with('success', 'Profile updated successfully.');
    }

    public function updatePassword(PasswordUpdateRequest $request): RedirectResponse
    {
        $user = Auth::user();

        $user->update([
            'password' => Hash::make($request->validated('password')),
        ]);

        AuditLogService::log(
            'profile.password_changed',
            $user,
            null,
            ['action' => 'User changed account password with current_password verification']
        );

        return redirect()->route('profile.show')
            ->with('success', 'Password changed successfully.');
    }
}
