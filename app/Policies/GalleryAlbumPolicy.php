<?php

namespace App\Policies;

use App\Enums\GalleryAlbumStatus;
use App\Enums\UserRole;
use App\Models\GalleryAlbum;
use App\Models\User;
use App\Services\ConsentService;

class GalleryAlbumPolicy
{
    public function view(User $user, GalleryAlbum $album): bool
    {
        if ($user->organization_id !== $album->organization_id) {
            return false;
        }

        if ($user->role === UserRole::Parent) {
            if ($album->status !== GalleryAlbumStatus::Released) {
                return false;
            }

            return $this->parentCanViewReleased($user, $album);
        }

        if ($album->status === GalleryAlbumStatus::Released) {
            return $this->staffForRoom($user, $album);
        }

        return $this->staffForRoom($user, $album);
    }

    public function create(User $user, \App\Models\Room $room): bool
    {
        return $this->staffForRoomOrg($user, $room);
    }

    public function release(User $user, GalleryAlbum $album): bool
    {
        return $this->staffForRoom($user, $album);
    }

    public function uploadItem(User $user, GalleryAlbum $album): bool
    {
        return $this->staffForRoom($user, $album);
    }

    private function parentCanViewReleased(User $user, GalleryAlbum $album): bool
    {
        $children = $user->guardianProfile?->children()
            ->whereHas('enrollments', fn ($q) => $q->where('room_id', $album->room_id)->where('status', 'active'))
            ->get() ?? collect();

        if ($children->isEmpty()) {
            return false;
        }

        $consent = app(ConsentService::class);

        foreach ($children as $child) {
            if ($consent->parentUserHasMediaConsentForChild($user, $child)) {
                return true;
            }
        }

        return false;
    }

    private function staffForRoom(User $user, GalleryAlbum $album): bool
    {
        return $this->staffForRoomOrg($user, $album->room);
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
