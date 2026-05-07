<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\SaasPlan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrganizationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Organization::class);

        $organizations = Organization::query()
            ->orderBy('name')
            ->paginate(50);

        return response()->json($organizations);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Organization::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['sometimes', 'string', 'max:255', 'unique:organizations,slug'],
            'billing_email' => ['nullable', 'email'],
        ]);

        $slug = $validated['slug'] ?? str()->slug($validated['name']).'-'.str()->random(4);

        $planId = SaasPlan::query()->where('is_active', true)->orderBy('id')->value('id');

        $organization = Organization::query()->create([
            'name' => $validated['name'],
            'slug' => $slug,
            'billing_email' => $validated['billing_email'] ?? null,
            'subscription_status' => SubscriptionStatus::Trial,
            'saas_plan_id' => $planId,
        ]);

        return response()->json($organization, 201);
    }

    public function show(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize('view', $organization);

        return response()->json($organization->load('branches'));
    }
}
