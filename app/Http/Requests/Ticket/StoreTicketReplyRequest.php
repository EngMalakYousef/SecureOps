<?php

namespace App\Http\Requests\Ticket;

use Illuminate\Foundation\Http\FormRequest;

class StoreTicketReplyRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ticket = $this->route('ticket');
        return $this->user()?->can('reply', $ticket) ?? false;
    }

    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'max:10000'],
            'is_internal_note' => ['nullable', 'boolean'],
            'status' => ['nullable', 'in:open,in_progress,resolved,closed'],
            'attachment' => ['nullable', 'file', 'max:10240'],
        ];
    }
}
