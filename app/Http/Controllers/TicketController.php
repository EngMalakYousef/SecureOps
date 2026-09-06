<?php

namespace App\Http\Controllers;

use App\Http\Requests\Ticket\StoreTicketReplyRequest;
use App\Http\Requests\Ticket\StoreTicketRequest;
use App\Http\Requests\Ticket\UpdateTicketRequest;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\FileStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(Request $request): View
    {
        $currentUser = Auth::user();

        $query = Ticket::with(['creator', 'assignedAgent', 'department'])->latest();

        // Scope queries by role
        if ($currentUser->isEmployee()) {
            $query->where('created_by', $currentUser->id);
        } elseif ($currentUser->isManager() && !$currentUser->isAdmin()) {
            $query->where('department_id', $currentUser->department_id);
        }

        $filters = $request->only(['search', 'status', 'priority', 'category', 'department']);
        $tickets = $query->filter($filters)->paginate(10)->withQueryString();

        $departments = Department::where('status', 'active')->get();

        return view('tickets.index', compact('tickets', 'departments', 'filters'));
    }

    public function create(): View
    {
        $this->authorize('create', Ticket::class);

        $departments = Department::where('status', 'active')->get();
        $categories = [
            'Technical Support',
            'Access Request',
            'Hardware',
            'Software & Licensing',
            'Human Resources',
            'Billing & Finance',
            'General',
        ];

        return view('tickets.create', compact('departments', 'categories'));
    }

    public function store(StoreTicketRequest $request): RedirectResponse
    {
        $currentUser = Auth::user();

        return DB::transaction(function () use ($request, $currentUser) {
            $ticketCount = Ticket::count() + 1;
            $ticketNumber = 'TCK-' . date('Ym') . '-' . str_pad((string)$ticketCount, 4, '0', STR_PAD_LEFT);

            $data = $request->validated();
            $data['ticket_number'] = $ticketNumber;
            $data['created_by'] = $currentUser->id;
            $data['status'] = 'open';

            $attachmentFile = $request->file('attachment');
            unset($data['attachment']);

            $ticket = Ticket::create($data);

            if ($attachmentFile) {
                FileStorageService::store($attachmentFile, $ticket, $currentUser);
            }

            AuditLogService::log(
                'ticket.created',
                $ticket,
                null,
                [
                    'ticket_number' => $ticket->ticket_number,
                    'subject' => $ticket->subject,
                    'category' => $ticket->category,
                    'priority' => $ticket->priority,
                    'department_id' => $ticket->department_id,
                ]
            );

            return redirect()->route('tickets.show', $ticket)
                ->with('success', "Support Ticket {$ticket->ticket_number} submitted successfully.");
        });
    }

    public function show(Ticket $ticket): View
    {
        $this->authorize('view', $ticket);
        $currentUser = Auth::user();

        $ticket->load([
            'creator',
            'assignedAgent',
            'department',
            'attachments.uploader',
            'replies.user',
            'replies.attachments.uploader',
        ]);

        // Filter out internal notes for regular employees
        $replies = $ticket->replies->filter(function ($reply) use ($currentUser) {
            if ($reply->is_internal_note && $currentUser->isEmployee()) {
                return false;
            }
            return true;
        });

        $assignableAgents = $currentUser->isAdmin()
            ? User::where('status', 'active')->whereIn('role_id', [1, 2])->get()
            : User::where('status', 'active')->where('department_id', $ticket->department_id)->get();

        return view('tickets.show', compact('ticket', 'replies', 'assignableAgents'));
    }

    public function edit(Ticket $ticket): View
    {
        $this->authorize('update', $ticket);
        $currentUser = Auth::user();

        $departments = Department::where('status', 'active')->get();
        $assignableAgents = $currentUser->isAdmin()
            ? User::where('status', 'active')->get()
            : User::where('status', 'active')->where('department_id', $ticket->department_id)->get();

        $categories = [
            'Technical Support',
            'Access Request',
            'Hardware',
            'Software & Licensing',
            'Human Resources',
            'Billing & Finance',
            'General',
        ];

        return view('tickets.edit', compact('ticket', 'departments', 'assignableAgents', 'categories'));
    }

    public function update(UpdateTicketRequest $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('update', $ticket);

        $oldValues = $ticket->only(['priority', 'status', 'assigned_to', 'department_id']);
        $data = $request->validated();

        if ($data['status'] === 'resolved' && !$ticket->resolved_at) {
            $data['resolved_at'] = now();
        } elseif ($data['status'] === 'closed' && !$ticket->closed_at) {
            $data['closed_at'] = now();
        }

        $ticket->update($data);

        AuditLogService::log(
            'ticket.updated',
            $ticket,
            $oldValues,
            $ticket->only(['priority', 'status', 'assigned_to', 'department_id'])
        );

        return redirect()->route('tickets.show', $ticket)
            ->with('success', "Ticket {$ticket->ticket_number} updated successfully.");
    }

    public function reply(StoreTicketReplyRequest $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('reply', $ticket);
        $currentUser = Auth::user();

        return DB::transaction(function () use ($request, $ticket, $currentUser) {
            $isInternal = false;
            if ($request->boolean('is_internal_note')) {
                if ($currentUser->can('addInternalNote', $ticket)) {
                    $isInternal = true;
                }
            }

            $reply = TicketReply::create([
                'ticket_id' => $ticket->id,
                'user_id' => $currentUser->id,
                'message' => $request->validated('message'),
                'is_internal_note' => $isInternal,
            ]);

            if ($request->hasFile('attachment')) {
                FileStorageService::store($request->file('attachment'), $reply, $currentUser);
            }

            // Optional status transition from reply form
            if ($request->filled('status') && in_array($request->input('status'), ['open', 'in_progress', 'resolved', 'closed'])) {
                $newStatus = $request->input('status');
                $updateData = ['status' => $newStatus];
                if ($newStatus === 'resolved' && !$ticket->resolved_at) {
                    $updateData['resolved_at'] = now();
                } elseif ($newStatus === 'closed' && !$ticket->closed_at) {
                    $updateData['closed_at'] = now();
                }
                $ticket->update($updateData);
            }

            AuditLogService::log(
                'ticket.replied',
                $ticket,
                null,
                [
                    'ticket_number' => $ticket->ticket_number,
                    'reply_id' => $reply->id,
                    'is_internal_note' => $isInternal,
                ]
            );

            return back()->with('success', 'Your reply has been posted.');
        });
    }

    public function destroy(Ticket $ticket): RedirectResponse
    {
        $this->authorize('delete', $ticket);

        $ticketNumber = $ticket->ticket_number;
        $ticket->delete();

        AuditLogService::log(
            'ticket.deleted',
            $ticket,
            ['ticket_number' => $ticketNumber, 'subject' => $ticket->subject],
            null
        );

        return redirect()->route('tickets.index')
            ->with('success', "Ticket {$ticketNumber} has been deleted.");
    }
}
