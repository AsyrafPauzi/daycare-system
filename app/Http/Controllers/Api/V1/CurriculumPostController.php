<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PublicationStatus;
use App\Http\Controllers\Controller;
use App\Models\CurriculumPost;
use App\Models\Organization;
use App\Models\Room;
use App\Policies\CurriculumPostPolicy;
use App\Services\PublicationWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CurriculumPostController extends Controller
{
    public function __construct(
        private PublicationWorkflowService $publication
    ) {}

    public function index(Request $request, Organization $organization, Room $room): JsonResponse
    {
        $this->assertRoomInOrg($organization, $room);
        $this->authorize('view', $organization);

        $posts = CurriculumPost::query()
            ->where('room_id', $room->id)
            ->with(['author:id,name'])
            ->orderByDesc('week_start_date')
            ->get()
            ->filter(fn (CurriculumPost $p) => $request->user()->can('view', $p))
            ->values();

        return response()->json(['data' => $posts]);
    }

    public function store(Request $request, Organization $organization, Room $room): JsonResponse
    {
        $this->assertRoomInOrg($organization, $room);
        abort_unless(app(CurriculumPostPolicy::class)->create($request->user(), $room), 403);

        $validated = $request->validate([
            'week_start_date' => ['required', 'date'],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:32000'],
        ]);

        $post = CurriculumPost::query()->create([
            'organization_id' => $organization->id,
            'room_id' => $room->id,
            'author_id' => $request->user()->id,
            'week_start_date' => $validated['week_start_date'],
            'title' => $validated['title'],
            'body' => $validated['body'],
            'status' => PublicationStatus::Draft,
        ]);

        return response()->json($post->load('author:id,name'), 201);
    }

    public function update(Request $request, Organization $organization, Room $room, CurriculumPost $curriculumPost): JsonResponse
    {
        $this->assertRoomInOrg($organization, $room);
        abort_if($curriculumPost->room_id !== $room->id, 404);
        $this->authorize('update', $curriculumPost);

        $validated = $request->validate([
            'week_start_date' => ['sometimes', 'date'],
            'title' => ['sometimes', 'string', 'max:255'],
            'body' => ['sometimes', 'string', 'max:32000'],
        ]);

        $curriculumPost->update($validated);

        return response()->json($curriculumPost->fresh()->load('author:id,name'));
    }

    public function publish(Request $request, Organization $organization, Room $room, CurriculumPost $curriculumPost): JsonResponse
    {
        $this->assertRoomInOrg($organization, $room);
        abort_if($curriculumPost->room_id !== $room->id, 404);
        $this->authorize('publish', $curriculumPost);

        $this->publication->publishCurriculum($curriculumPost->fresh());

        return response()->json($curriculumPost->fresh());
    }

    private function assertRoomInOrg(Organization $organization, Room $room): void
    {
        abort_if($room->branch->organization_id !== $organization->id, 404);
    }
}
