<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Child;
use App\Models\User;

class ChildPolicy
{
    public function viewAttendance(User $user, Child $child): bool
    {
        if ($user->organization_id !== $child->organization_id) {
            return false;
        }

        return match ($user->role) {
            UserRole::Parent => $this->parentGuardianOf($user, $child),
            UserRole::Teacher => $this->teacherAssignedToChildRoom($user, $child),
            UserRole::CenterAdmin, UserRole::BranchAdmin, UserRole::Registrar => true,
            UserRole::Finance, UserRole::SuperAdmin => false,
        };
    }

    public function recordAttendance(User $user, Child $child): bool
    {
        if ($user->organization_id !== $child->organization_id) {
            return false;
        }

        return match ($user->role) {
            UserRole::Parent => $this->parentGuardianOf($user, $child),
            UserRole::Teacher => $this->teacherAssignedToChildRoom($user, $child),
            UserRole::CenterAdmin, UserRole::BranchAdmin => true,
            UserRole::Registrar, UserRole::Finance, UserRole::SuperAdmin => false,
        };
    }

    private function parentGuardianOf(User $user, Child $child): bool
    {
        return $user->guardianProfile?->children()->where('children.id', $child->id)->exists() ?? false;
    }

    private function teacherAssignedToChildRoom(User $user, Child $child): bool
    {
        $roomIds = $user->rooms()->pluck('rooms.id');

        return $child->enrollments()
            ->where('status', 'active')
            ->whereIn('room_id', $roomIds)
            ->exists();
    }
}
