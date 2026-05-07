<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\GalleryAlbumStatus;
use App\Http\Controllers\Controller;
use App\Models\GalleryAlbum;
use App\Models\GalleryItem;
use App\Models\Organization;
use App\Models\Room;
use App\Policies\GalleryAlbumPolicy;
use App\Services\GalleryAlbumWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class GalleryAlbumController extends Controller
{
    public function __construct(
        private GalleryAlbumWorkflowService $workflow
    ) {}

    public function index(Request $request, Organization $organization, Room $room): JsonResponse
    {
        $this->assertRoomInOrg($organization, $room);
        $this->authorize('view', $organization);

        $albums = GalleryAlbum::query()
            ->where('room_id', $room->id)
            ->with(['createdBy:id,name'])
            ->withCount('items')
            ->orderByDesc('album_date')
            ->get()
            ->filter(fn (GalleryAlbum $a) => $request->user()->can('view', $a))
            ->values();

        return response()->json(['data' => $albums]);
    }

    public function store(Request $request, Organization $organization, Room $room): JsonResponse
    {
        $this->assertRoomInOrg($organization, $room);
        abort_unless(app(GalleryAlbumPolicy::class)->create($request->user(), $room), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'album_date' => ['required', 'date'],
        ]);

        $album = GalleryAlbum::query()->create([
            'organization_id' => $organization->id,
            'room_id' => $room->id,
            'created_by_user_id' => $request->user()->id,
            'title' => $validated['title'],
            'album_date' => $validated['album_date'],
            'status' => GalleryAlbumStatus::Draft,
        ]);

        return response()->json($album->load('createdBy:id,name'), 201);
    }

    public function show(Request $request, Organization $organization, GalleryAlbum $album): JsonResponse
    {
        abort_if($album->organization_id !== $organization->id, 404);
        $this->authorize('view', $album);

        return response()->json(
            $album->load(['room:id,name', 'items', 'createdBy:id,name'])
        );
    }

    public function release(Request $request, Organization $organization, GalleryAlbum $album): JsonResponse
    {
        abort_if($album->organization_id !== $organization->id, 404);
        $this->authorize('release', $album);

        $this->workflow->release($album->fresh());

        return response()->json($album->fresh());
    }

    public function storeItem(Request $request, Organization $organization, GalleryAlbum $album): JsonResponse
    {
        abort_if($album->organization_id !== $organization->id, 404);
        $this->authorize('uploadItem', $album);

        $validated = $request->validate([
            'file' => ['required', 'file', 'max:10240'],
            'caption' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        $file = $validated['file'];
        $dir = 'gallery/'.$organization->id.'/'.$album->id;
        $name = Str::uuid() . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs($dir, $name, 'public');

        $item = GalleryItem::query()->create([
            'gallery_album_id' => $album->id,
            'caption' => $validated['caption'] ?? null,
            'storage_path' => $path,
            'mime_type' => $file->getMimeType(),
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        return response()->json($item, 201);
    }

    private function assertRoomInOrg(Organization $organization, Room $room): void
    {
        abort_if($room->branch->organization_id !== $organization->id, 404);
    }
}
