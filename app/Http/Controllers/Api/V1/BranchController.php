<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Organization;
use App\Services\TenantMeteringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BranchController extends Controller
{
    public function __construct(
        private TenantMeteringService $metering
    ) {}
    public function index(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize('viewBranchDirectory', $organization);

        $branches = Branch::query()
            ->where('organization_id', $organization->id)
            ->orderBy('name')
            ->withCount('rooms')
            ->get();

        return response()->json(['data' => $branches]);
    }

    public function store(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize('manageBranches', $organization);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:32'],
            'address' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $this->metering->assertCanAddBranch($organization);

        $branch = Branch::query()->create([
            'organization_id' => $organization->id,
            'name' => $validated['name'],
            'code' => $validated['code'] ?? null,
            'address' => $validated['address'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json($branch, 201);
    }

    public function show(Request $request, Organization $organization, Branch $branch): JsonResponse
    {
        $this->authorize('viewBranchDirectory', $organization);
        abort_if($branch->organization_id !== $organization->id, 404);

        return response()->json($branch->load('rooms'));
    }
}
