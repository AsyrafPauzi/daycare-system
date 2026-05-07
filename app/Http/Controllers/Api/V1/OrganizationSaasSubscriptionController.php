<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Services\TenantMeteringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrganizationSaasSubscriptionController extends Controller
{
    public function __construct(
        private TenantMeteringService $metering,
    ) {}

    public function show(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize('viewPlatformSubscription', $organization);

        $organization->load('saasPlan');

        return response()->json([
            'subscription_status' => $organization->subscription_status->value,
            'saas_plan' => $organization->saasPlan,
            'saas_stripe_customer_id' => $organization->saas_stripe_customer_id,
            'saas_current_period_end' => $organization->saas_current_period_end?->toIso8601String(),
            'usage' => $this->metering->usage($organization),
            'plan_violations' => $this->metering->planViolations($organization),
        ]);
    }

    public function update(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize('managePlatformSubscription', $organization);

        $validated = $request->validate([
            'subscription_status' => ['sometimes', Rule::enum(SubscriptionStatus::class)],
            'saas_plan_id' => ['nullable', 'exists:saas_plans,id'],
            'saas_stripe_customer_id' => ['nullable', 'string', 'max:255'],
            'saas_current_period_end' => ['nullable', 'date'],
        ]);

        $organization->update($validated);
        $organization->refresh()->load('saasPlan');

        return response()->json([
            'subscription_status' => $organization->subscription_status->value,
            'saas_plan' => $organization->saasPlan,
            'saas_stripe_customer_id' => $organization->saas_stripe_customer_id,
            'saas_current_period_end' => $organization->saas_current_period_end?->toIso8601String(),
            'usage' => $this->metering->usage($organization),
            'plan_violations' => $this->metering->planViolations($organization),
        ]);
    }
}
