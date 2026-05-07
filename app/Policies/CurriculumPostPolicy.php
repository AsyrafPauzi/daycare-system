<?php

namespace App\Policies;

use App\Enums\PublicationStatus;
use App\Enums\UserRole;
use App\Models\CurriculumPost;
use App\Models\User;

class CurriculumPostPolicy
{
    public function view(User $user, CurriculumPost $post): bool
    {
        if ($user->organization_id !== $post->organization_id) {
            return false;
        }

        if ($user->role === UserRole::Parent) {
            if ($post->status !== PublicationStatus::Published) {
                return false;
            }

            return $user->guardianProfile?->children()
                ->whereHas('enrollments', fn ($q) => $q->where('room_id', $post->room_id)->where('status', 'active'))
                ->exists() ?? false;
        }

        if ($post->status === PublicationStatus::Published) {
            return $this->staffForRoom($user, $post);
        }

        return $this->staffForRoom($user, $post);
    }

    public function create(User $user, \App\Models\Room $room): bool
    {
        return $this->staffForRoomOrg($user, $room);
    }

    public function update(User $user, CurriculumPost $post): bool
    {
        return $this->staffForRoom($user, $post);
    }

    public function publish(User $user, CurriculumPost $post): bool
    {
        return $this->staffForRoom($user, $post);
    }

    private function staffForRoom(User $user, CurriculumPost $post): bool
    {
        return $this->staffForRoomOrg($user, $post->room);
    }

    private function staffForRoomOrg(User $user, \App\Models\Room $room): bool
    {
        if ($user->organization_id !== $room->branch->organization_id) {
            return false;
        }

        if (in_array($user->role, [UserRole::CenterAdmin, UserRole::BranchAdmin, UserRole::Registrar], true)) {
            return true;
        }

        if ($user->role === UserRole::Teacher) {
            return $user->rooms()->where('rooms.id', $room->id)->exists();
        }

        return false;
    }
}
