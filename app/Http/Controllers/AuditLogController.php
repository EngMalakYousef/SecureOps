<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', AuditLog::class);
        $currentUser = Auth::user();

        $query = AuditLog::with('user')->latest('created_at');

        if ($currentUser->isManager() && !$currentUser->isAdmin()) {
            $deptUserIds = User::where('department_id', $currentUser->department_id)->pluck('id');
            $query->whereIn('user_id', $deptUserIds);
        }

        $filters = $request->only(['event', 'user_id', 'ip_address', 'date_from', 'date_to']);
        $auditLogs = $query->filter($filters)->paginate(15)->withQueryString();

        $users = $currentUser->isAdmin()
            ? User::orderBy('name')->get()
            : User::where('department_id', $currentUser->department_id)->orderBy('name')->get();

        $eventTypes = AuditLog::select('event')->distinct()->pluck('event');

        return view('audit.index', compact('auditLogs', 'users', 'eventTypes', 'filters'));
    }

    public function show(AuditLog $auditLog): View
    {
        $this->authorize('view', $auditLog);

        $auditLog->load('user');

        return view('audit.show', compact('auditLog'));
    }
}
