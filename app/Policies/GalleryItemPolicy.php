<?php

namespace App\Policies;

use App\Models\GalleryItem;
use App\Models\User;

class GalleryItemPolicy
{
    public function viewFile(User $user, GalleryItem $item): bool
    {
        return app(GalleryAlbumPolicy::class)->view($user, $item->album);
    }
}
