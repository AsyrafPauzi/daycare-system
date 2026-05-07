<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Child;
use App\Models\MessageThread;
use App\Models\Organization;
use App\Models\User;

class MessageThreadPolicy
{
    public function startOnChild(User $user, Child $child): bool
    {
        return app(ChildPolicy::class)->viewAttendance($user, $child);
    }

    public function view(User $user, MessageThread $thread): bool
    {
        return $thread->participants()->where('users.id', $user->id)->exists();
    }

    public function create(User $user, Organization $organization): bool
    {
        if ($user->organization_id !== $organization->id) {
            return false;
        }

        return in_array($user->role, [
            UserRole::Parent,
            UserRole::Teacher,
            UserRole::CenterAdmin,
            UserRole::BranchAdmin,
            UserRole::Registrar,
        ], true);
    }

    public function postMessage(User $user, MessageThread $thread): bool
    {
        return $this->view($user, $thread);
    }
}
