<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\FeePlan;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FeePlanController extends Controller
{
    public function index(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize('viewSchoolParentBilling', $organization);

        $plans = FeePlan::query()
            ->where('organization_id', $organization->id)
            ->orderBy('name')
            ->get();

        return response()->json(['data' => $plans]);
    }

    public function store(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize('manageSchoolParentBilling', $organization);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'amount_cents' => ['required', 'integer', 'min:1'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'billing_cycle' => ['sometimes', 'string', 'max:32'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $plan = FeePlan::query()->create([
            'organization_id' => $organization->id,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'amount_cents' => $validated['amount_cents'],
            'currency' => strtoupper($validated['currency'] ?? 'MYR'),
            'billing_cycle' => $validated['billing_cycle'] ?? 'monthly',
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json($plan, 201);
    }

    public function update(Request $request, Organization $organization, FeePlan $feePlan): JsonResponse
    {
        $this->authorize('manageSchoolParentBilling', $organization);
        abort_if($feePlan->organization_id !== $organization->id, 404);

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'amount_cents' => ['sometimes', 'integer', 'min:1'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'billing_cycle' => ['sometimes', 'string', 'max:32'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $feePlan->update($validated);

        return response()->json($feePlan->fresh());
    }
}
