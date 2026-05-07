<?php

namespace App\Http\Middleware;

use App\Enums\SubscriptionStatus;
use App\Models\Organization;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePartnerOrganizationSubscriptionActive
{
    /**
     * Block partner API when the tenant is suspended (same rule as user API, without a user context).
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Organization|null $organization */
        $organization = $request->route('organization');
        if (! $organization || $organization->subscription_status !== SubscriptionStatus::Suspended) {
            return $next($request);
        }

        return response()->json([
            'message' => __('This school account is suspended. Contact support or update platform billing.'),
            'code' => 'organization_suspended',
        ], 403);
    }
}
