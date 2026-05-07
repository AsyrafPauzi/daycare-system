<?php

namespace App\Policies;

use App\Enums\PublicationStatus;
use App\Enums\UserRole;
use App\Models\DiaryEntry;
use App\Models\User;

class DiaryEntryPolicy
{
    public function view(User $user, DiaryEntry $entry): bool
    {
        if ($user->organization_id !== $entry->organization_id) {
            return false;
        }

        if ($entry->status === PublicationStatus::Published) {
            if ($user->role === UserRole::Parent) {
                return $user->guardianProfile?->children()->where('children.id', $entry->child_id)->exists() ?? false;
            }

            return app(ChildPolicy::class)->viewAttendance($user, $entry->child);
        }

        return $this->staffCanEdit($user, $entry);
    }

    public function create(User $user, \App\Models\Child $child): bool
    {
        return app(IncidentPolicy::class)->create($user, $child);
    }

    public function update(User $user, DiaryEntry $entry): bool
    {
        return $this->staffCanEdit($user, $entry);
    }

    public function publish(User $user, DiaryEntry $entry): bool
    {
        return $this->staffCanEdit($user, $entry);
    }

    private function staffCanEdit(User $user, DiaryEntry $entry): bool
    {
        if ($user->organization_id !== $entry->organization_id) {
            return false;
        }

        if (in_array($user->role, [UserRole::CenterAdmin, UserRole::BranchAdmin, UserRole::Registrar], true)) {
            return true;
        }

        if ($user->role === UserRole::Teacher) {
            return $entry->author_id === $user->id
                || app(ChildPolicy::class)->viewAttendance($user, $entry->child);
        }

        return false;
    }
}
