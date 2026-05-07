<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Room;
use App\Models\User;

class RoomPolicy
{
    /**
     * Roster of enrolled children (for attendance, phase 2).
     */
    public function viewRoster(User $user, Room $room): bool
    {
        $organizationId = $room->branch->organization_id;
        if ($user->organization_id !== $organizationId) {
            return false;
        }

        return match ($user->role) {
            UserRole::Teacher => $user->rooms()->where('rooms.id', $room->id)->exists(),
            UserRole::CenterAdmin, UserRole::BranchAdmin, UserRole::Registrar => true,
            default => false,
        };
    }
}
