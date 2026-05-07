<?php

namespace App\Services;

use App\Enums\GalleryAlbumStatus;
use App\Models\GalleryAlbum;
use Illuminate\Validation\ValidationException;

class GalleryAlbumWorkflowService
{
    public function release(GalleryAlbum $album): void
    {
        if ($album->status === GalleryAlbumStatus::Released) {
            throw ValidationException::withMessages([
                'status' => [__('Album already released.')],
            ]);
        }

        if ($album->items()->count() === 0) {
            throw ValidationException::withMessages([
                'items' => [__('Add at least one media item before release.')],
            ]);
        }

        $album->update([
            'status' => GalleryAlbumStatus::Released,
            'released_at' => now(),
        ]);
    }
}
