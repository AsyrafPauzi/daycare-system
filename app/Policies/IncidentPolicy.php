<?php

namespace App\Policies;

use App\Enums\IncidentStatus;
use App\Enums\UserRole;
use App\Models\Child;
use App\Models\Incident;
use App\Models\User;

class IncidentPolicy
{
    public function view(User $user, Incident $incident): bool
    {
        if ($user->organization_id !== $incident->organization_id) {
            return false;
        }

        if (in_array($user->role, [
            UserRole::CenterAdmin,
            UserRole::BranchAdmin,
            UserRole::Teacher,
            UserRole::Registrar,
        ], true)) {
            return $this->staffCanAccessChild($user, $incident->child);
        }

        if ($user->role === UserRole::Parent) {
            return $this->parentSeesIncident($user, $incident);
        }

        return false;
    }

    public function create(User $user, Child $child): bool
    {
        if ($user->organization_id !== $child->organization_id) {
            return false;
        }

        return match ($user->role) {
            UserRole::CenterAdmin, UserRole::BranchAdmin, UserRole::Registrar => true,
            UserRole::Teacher => $this->teacherAssignedToChildRoom($user, $child),
            default => false,
        };
    }

    public function submit(User $user, Incident $incident): bool
    {
        return $this->staffManages($user, $incident);
    }

    public function notifyParent(User $user, Incident $incident): bool
    {
        return $this->staffManages($user, $incident);
    }

    public function acknowledge(User $user, Incident $incident): bool
    {
        if ($user->role !== UserRole::Parent || $incident->status !== IncidentStatus::ParentNotified) {
            return false;
        }

        return $this->parentGuardianOf($user, $incident->child);
    }

    public function close(User $user, Incident $incident): bool
    {
        return $this->staffManages($user, $incident);
    }

    private function staffManages(User $user, Incident $incident): bool
    {
        if ($user->organization_id !== $incident->organization_id) {
            return false;
        }

        return in_array($user->role, [
            UserRole::CenterAdmin,
            UserRole::BranchAdmin,
            UserRole::Teacher,
            UserRole::Registrar,
        ], true) && $this->staffCanAccessChild($user, $incident->child);
    }

    private function staffCanAccessChild(User $user, Child $child): bool
    {
        return match ($user->role) {
            UserRole::CenterAdmin, UserRole::BranchAdmin, UserRole::Registrar => true,
            UserRole::Teacher => $this->teacherAssignedToChildRoom($user, $child),
            default => false,
        };
    }

    private function parentSeesIncident(User $user, Incident $incident): bool
    {
        if (! $this->parentGuardianOf($user, $incident->child)) {
            return false;
        }

        return in_array($incident->status, [
            IncidentStatus::ParentNotified,
            IncidentStatus::Acknowledged,
            IncidentStatus::Closed,
        ], true);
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
