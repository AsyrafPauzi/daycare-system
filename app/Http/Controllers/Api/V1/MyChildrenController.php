<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MyChildrenController extends Controller
{
    public function index(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize('viewMyChildren', $organization);

        $guardian = $request->user()->guardianProfile;
        if (! $guardian || $guardian->organization_id !== $organization->id) {
            return response()->json(['data' => []]);
        }

        $children = $guardian->children()
            ->with([
                'enrollments' => fn ($q) => $q->where('status', 'active'),
                'enrollments.branch:id,name,code',
                'enrollments.room:id,name',
            ])
            ->get();

        return response()->json([
            'data' => $children->map(fn ($child) => [
                'id' => $child->id,
                'first_name' => $child->first_name,
                'last_name' => $child->last_name,
                'date_of_birth' => $child->date_of_birth?->toDateString(),
                'enrollments' => $child->enrollments->map(fn ($e) => [
                    'id' => $e->id,
                    'status' => $e->status,
                    'branch' => $e->branch ? ['id' => $e->branch->id, 'name' => $e->branch->name] : null,
                    'room' => $e->room ? ['id' => $e->room->id, 'name' => $e->room->name] : null,
                ]),
            ]),
        ]);
    }
}
