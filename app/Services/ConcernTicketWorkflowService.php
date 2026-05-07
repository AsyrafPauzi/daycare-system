<?php

namespace App\Services;

use App\Enums\ConcernTicketStatus;
use App\Models\ConcernTicket;
use Illuminate\Validation\ValidationException;

class ConcernTicketWorkflowService
{
    public function applyStatus(ConcernTicket $ticket, ConcernTicketStatus $next): void
    {
        $current = $ticket->status;

        $allowed = match ($current) {
            ConcernTicketStatus::Open => [ConcernTicketStatus::InProgress, ConcernTicketStatus::Closed],
            ConcernTicketStatus::InProgress => [ConcernTicketStatus::Resolved, ConcernTicketStatus::Closed],
            ConcernTicketStatus::Resolved => [ConcernTicketStatus::Closed],
            ConcernTicketStatus::Closed => [],
        };

        if (! in_array($next, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => [__('Invalid status transition.')],
            ]);
        }

        $updates = ['status' => $next];

        if ($next === ConcernTicketStatus::Resolved) {
            $updates['resolved_at'] = now();
        }
        if ($next === ConcernTicketStatus::Closed) {
            $updates['closed_at'] = now();
        }

        $ticket->update($updates);
    }
}
