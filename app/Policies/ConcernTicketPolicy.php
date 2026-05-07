<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\ConcernTicket;
use App\Models\User;

class ConcernTicketPolicy
{
    public function view(User $user, ConcernTicket $ticket): bool
    {
        if ($user->organization_id !== $ticket->organization_id) {
            return false;
        }

        if ($ticket->created_by_user_id === $user->id) {
            return true;
        }

        return $this->staffCanManage($user, $ticket);
    }

    public function create(User $user, \App\Models\Organization $organization): bool
    {
        return $user->organization_id === $organization->id && $user->role === UserRole::Parent;
    }

    public function update(User $user, ConcernTicket $ticket): bool
    {
        return $this->staffCanManage($user, $ticket);
    }

    private function staffCanManage(User $user, ConcernTicket $ticket): bool
    {
        if ($user->organization_id !== $ticket->organization_id) {
            return false;
        }

        return in_array($user->role, [
            UserRole::CenterAdmin,
            UserRole::BranchAdmin,
            UserRole::Registrar,
        ], true);
    }
}
