<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PublicationStatus;
use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Models\DiaryEntry;
use App\Models\Organization;
use App\Policies\DiaryEntryPolicy;
use App\Services\PublicationWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DiaryEntryController extends Controller
{
    public function __construct(
        private PublicationWorkflowService $publication
    ) {}

    public function index(Request $request, Organization $organization, Child $child): JsonResponse
    {
        abort_if($child->organization_id !== $organization->id, 404);
        $this->authorize('view', $organization);

        $entries = DiaryEntry::query()
            ->where('child_id', $child->id)
            ->with(['author:id,name'])
            ->orderByDesc('entry_date')
            ->get()
            ->filter(fn (DiaryEntry $e) => $request->user()->can('view', $e))
            ->values();

        return response()->json(['data' => $entries]);
    }

    public function store(Request $request, Organization $organization, Child $child): JsonResponse
    {
        abort_if($child->organization_id !== $organization->id, 404);
        abort_unless(app(DiaryEntryPolicy::class)->create($request->user(), $child), 403);

        $validated = $request->validate([
            'entry_date' => ['required', 'date'],
            'title' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:16000'],
        ]);

        $entry = DiaryEntry::query()->create([
            'organization_id' => $organization->id,
            'child_id' => $child->id,
            'author_id' => $request->user()->id,
            'entry_date' => $validated['entry_date'],
            'title' => $validated['title'] ?? null,
            'body' => $validated['body'],
            'status' => PublicationStatus::Draft,
        ]);

        return response()->json($entry->load('author:id,name'), 201);
    }

    public function update(Request $request, Organization $organization, Child $child, DiaryEntry $entry): JsonResponse
    {
        abort_if($child->organization_id !== $organization->id || $entry->child_id !== $child->id, 404);
        $this->authorize('update', $entry);

        $validated = $request->validate([
            'entry_date' => ['sometimes', 'date'],
            'title' => ['nullable', 'string', 'max:255'],
            'body' => ['sometimes', 'string', 'max:16000'],
        ]);

        $entry->update($validated);

        return response()->json($entry->fresh()->load('author:id,name'));
    }

    public function publish(Request $request, Organization $organization, Child $child, DiaryEntry $entry): JsonResponse
    {
        abort_if($child->organization_id !== $organization->id || $entry->child_id !== $child->id, 404);
        $this->authorize('publish', $entry);

        $this->publication->publishDiary($entry->fresh());

        return response()->json($entry->fresh());
    }
}
