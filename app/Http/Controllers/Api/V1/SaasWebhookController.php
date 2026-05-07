<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Services\OrganizationSubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Stub for Stripe **platform** (SaaS) webhooks — separate customer from school→parent payments.
 */
class SaasWebhookController extends Controller
{
    public function stripe(Request $request, OrganizationSubscriptionService $subscription): JsonResponse
    {
        $validated = $request->validate([
            'organization_id' => ['required', 'exists:organizations,id'],
            'event_type' => ['required', 'string', 'max:128'],
            'suspend' => ['sometimes', 'boolean'],
        ]);

        $organization = Organization::query()->findOrFail($validated['organization_id']);
        $subscription->applyFromWebhook(
            $organization,
            $validated['event_type'],
            (bool) ($validated['suspend'] ?? false)
        );

        return response()->json(['received' => true]);
    }
}
