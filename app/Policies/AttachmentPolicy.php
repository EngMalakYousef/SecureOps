<?php

namespace App\Policies;

use App\Models\Attachment;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class AttachmentPolicy
{
    use HandlesAuthorization;

    public function before(User $user, string $ability): ?bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return null;
    }

    public function download(User $user, Attachment $attachment): bool
    {
        if ($attachment->uploaded_by === $user->id) {
            return true;
        }

        $attachable = $attachment->attachable;

        if ($attachable instanceof Task) {
            return $user->can('view', $attachable);
        }

        if ($attachable instanceof Ticket) {
            return $user->can('view', $attachable);
        }

        if ($attachable instanceof TaskComment) {
            return $user->can('view', $attachable->task);
        }

        if ($attachable instanceof TicketReply) {
            // Check if internal note and user is employee
            if ($attachable->is_internal_note && $user->isEmployee()) {
                return false;
            }
            return $user->can('view', $attachable->ticket);
        }

        return false;
    }

    public function delete(User $user, Attachment $attachment): bool
    {
        return $attachment->uploaded_by === $user->id;
    }
}
