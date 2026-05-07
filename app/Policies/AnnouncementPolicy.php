<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Announcement;
use App\Models\Organization;
use App\Models\User;

class AnnouncementPolicy
{
    public function create(User $user, Organization $organization): bool
    {
        if ($user->organization_id !== $organization->id) {
            return false;
        }

        return in_array($user->role, [UserRole::CenterAdmin, UserRole::BranchAdmin], true);
    }

    public function update(User $user, Announcement $announcement): bool
    {
        if ($user->organization_id !== $announcement->organization_id) {
            return false;
        }

        if ($user->role === UserRole::CenterAdmin) {
            return true;
        }

        return $user->role === UserRole::BranchAdmin && $announcement->author_id === $user->id;
    }

    public function delete(User $user, Announcement $announcement): bool
    {
        return $user->organization_id === $announcement->organization_id
            && $user->role === UserRole::CenterAdmin;
    }
}
