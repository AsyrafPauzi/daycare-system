<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\GalleryItem;
use App\Models\Organization;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GalleryItemFileController extends Controller
{
    public function show(Request $request, Organization $organization, GalleryItem $galleryItem): StreamedResponse
    {
        $galleryItem->load('album');
        abort_if($galleryItem->album->organization_id !== $organization->id, 404);
        $this->authorize('viewFile', $galleryItem);

        abort_unless(Storage::disk('public')->exists($galleryItem->storage_path), 404);

        return Storage::disk('public')->response($galleryItem->storage_path, null, [
            'Content-Type' => $galleryItem->mime_type ?? 'application/octet-stream',
        ]);
    }
}
