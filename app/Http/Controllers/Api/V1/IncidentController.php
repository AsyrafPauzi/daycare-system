<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\IncidentStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Models\Incident;
use App\Models\Organization;
use App\Policies\IncidentPolicy;
use App\Services\IncidentWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IncidentController extends Controller
{
    public function __construct(
        private IncidentWorkflowService $workflow
    ) {}

    public function index(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize('view', $organization);

        $user = $request->user();

        if ($user->role !== UserRole::Parent) {
            $this->authorize('operateIncidents', $organization);
        }

        $query = Incident::query()
            ->where('organization_id', $organization->id)
            ->with(['child:id,first_name,last_name', 'createdBy:id,name'])
            ->orderByDesc('created_at');

        if ($user->role === UserRole::Parent) {
            $childIds = $user->guardianProfile?->children()->pluck('children.id') ?? collect();
            if ($childIds->isEmpty()) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('child_id', $childIds)
                    ->whereIn('status', [
                        IncidentStatus::ParentNotified,
                        IncidentStatus::Acknowledged,
                        IncidentStatus::Closed,
                    ]);
            }
        } elseif ($user->role === UserRole::Teacher) {
            $roomIds = $user->rooms()->pluck('rooms.id');
            $query->whereHas('child.enrollments', function ($q) use ($roomIds) {
                $q->where('status', 'active')->whereIn('room_id', $roomIds);
            });
        }

        return response()->json(['data' => $query->limit(100)->get()]);
    }

    public function store(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize('operateIncidents', $organization);

        $validated = $request->validate([
            'child_id' => ['required', 'exists:children,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:8000'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'room_id' => ['nullable', 'exists:rooms,id'],
        ]);

        $child = Child::query()->findOrFail($validated['child_id']);
        abort_if($child->organization_id !== $organization->id, 404);

        abort_unless(app(IncidentPolicy::class)->create($request->user(), $child), 403);

        if (! empty($validated['branch_id'])) {
            abort_unless(
                \App\Models\Branch::query()->where('id', $validated['branch_id'])->where('organization_id', $organization->id)->exists(),
                404
            );
        }
        if (! empty($validated['room_id'])) {
            $room = \App\Models\Room::query()->findOrFail($validated['room_id']);
            abort_if($room->branch->organization_id !== $organization->id, 404);
        }

        $incident = Incident::query()->create([
            'organization_id' => $organization->id,
            'branch_id' => $validated['branch_id'] ?? null,
            'room_id' => $validated['room_id'] ?? null,
            'child_id' => $child->id,
            'created_by_user_id' => $request->user()->id,
            'status' => IncidentStatus::Draft,
            'title' => $validated['title'],
            'description' => $validated['description'],
        ]);

        return response()->json($incident->load(['child:id,first_name,last_name']), 201);
    }

    public function show(Request $request, Organization $organization, Incident $incident): JsonResponse
    {
        abort_if($incident->organization_id !== $organization->id, 404);
        $this->authorize('view', $incident);

        return response()->json(
            $incident->load(['child:id,first_name,last_name', 'createdBy:id,name', 'branch:id,name', 'room:id,name'])
        );
    }

    public function submit(Request $request, Organization $organization, Incident $incident): JsonResponse
    {
        abort_if($incident->organization_id !== $organization->id, 404);
        $this->authorize('submit', $incident);

        $this->workflow->submit($incident->fresh());

        return response()->json($incident->fresh());
    }

    public function notifyParent(Request $request, Organization $organization, Incident $incident): JsonResponse
    {
        abort_if($incident->organization_id !== $organization->id, 404);
        $this->authorize('notifyParent', $incident);

        $this->workflow->notifyParent($incident->fresh());

        return response()->json($incident->fresh());
    }

    public function acknowledge(Request $request, Organization $organization, Incident $incident): JsonResponse
    {
        abort_if($incident->organization_id !== $organization->id, 404);
        $this->authorize('acknowledge', $incident);

        $this->workflow->acknowledge($incident->fresh(), $request->user());

        return response()->json($incident->fresh());
    }

    public function close(Request $request, Organization $organization, Incident $incident): JsonResponse
    {
        abort_if($incident->organization_id !== $organization->id, 404);
        $this->authorize('close', $incident);

        $this->workflow->close($incident->fresh());

        return response()->json($incident->fresh());
    }
}
