<?php

namespace App\Policies;

use App\Models\Child;
use App\Models\User;
use App\Enums\UserRole;

class ConsentRecordPolicy
{
    public function manageForChild(User $user, Child $child): bool
    {
        if ($user->organization_id !== $child->organization_id || $user->role !== UserRole::Parent) {
            return false;
        }

        return $user->guardianProfile?->children()->where('children.id', $child->id)->exists() ?? false;
    }
}
