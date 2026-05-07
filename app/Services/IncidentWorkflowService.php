<?php

namespace App\Services;

use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class IncidentWorkflowService
{
    public function submit(Incident $incident): void
    {
        if ($incident->status !== IncidentStatus::Draft) {
            throw ValidationException::withMessages([
                'status' => [__('Only draft incidents can be submitted.')],
            ]);
        }

        $incident->update(['status' => IncidentStatus::Submitted]);
    }

    public function notifyParent(Incident $incident): void
    {
        if (! in_array($incident->status, [IncidentStatus::Draft, IncidentStatus::Submitted], true)) {
            throw ValidationException::withMessages([
                'status' => [__('Incident cannot be marked parent-notified from this state.')],
            ]);
        }

        $incident->update([
            'status' => IncidentStatus::ParentNotified,
            'parent_notified_at' => now(),
        ]);
    }

    public function acknowledge(Incident $incident, User $user): void
    {
        if ($incident->status !== IncidentStatus::ParentNotified) {
            throw ValidationException::withMessages([
                'status' => [__('Parent can only acknowledge after notification.')],
            ]);
        }

        $incident->update([
            'status' => IncidentStatus::Acknowledged,
            'acknowledged_at' => now(),
        ]);
    }

    public function close(Incident $incident): void
    {
        if ($incident->status === IncidentStatus::Closed) {
            throw ValidationException::withMessages([
                'status' => [__('Incident is already closed.')],
            ]);
        }

        if ($incident->status === IncidentStatus::Draft) {
            throw ValidationException::withMessages([
                'status' => [__('Submit or notify parent before closing.')],
            ]);
        }

        $incident->update([
            'status' => IncidentStatus::Closed,
            'closed_at' => now(),
        ]);
    }
}
