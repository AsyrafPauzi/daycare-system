<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Child;
use App\Models\Organization;
use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    public function index(Request $request, Organization $organization, Branch $branch): JsonResponse
    {
        $this->authorize('viewBranchDirectory', $organization);
        abort_if($branch->organization_id !== $organization->id, 404);

        $rooms = Room::query()
            ->where('branch_id', $branch->id)
            ->orderBy('name')
            ->with('teachers:id,name,email')
            ->get();

        return response()->json(['data' => $rooms]);
    }

    public function store(Request $request, Organization $organization, Branch $branch): JsonResponse
    {
        $this->authorize('manageRooms', $organization);
        abort_if($branch->organization_id !== $organization->id, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'age_group' => ['nullable', 'string', 'max:64'],
        ]);

        $room = Room::query()->create([
            'branch_id' => $branch->id,
            'name' => $validated['name'],
            'age_group' => $validated['age_group'] ?? null,
        ]);

        return response()->json($room, 201);
    }

    /**
     * Children with an active enrollment in this room (roster for attendance).
     */
    public function enrolledChildren(Request $request, Organization $organization, Branch $branch, Room $room): JsonResponse
    {
        $this->authorize('viewBranchDirectory', $organization);
        abort_if($branch->organization_id !== $organization->id, 404);
        abort_if($room->branch_id !== $branch->id, 404);
        $this->authorize('viewRoster', $room);

        $children = Child::query()
            ->where('organization_id', $organization->id)
            ->whereHas('enrollments', function ($q) use ($room) {
                $q->where('room_id', $room->id)->where('status', 'active');
            })
            ->orderBy('first_name')
            ->get(['id', 'first_name', 'last_name']);

        return response()->json(['data' => $children]);
    }
}
