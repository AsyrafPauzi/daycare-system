<?php

namespace App\Http\Middleware;

use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOrganizationSubscriptionActive
{
    /**
     * Block tenant API usage when the organization is suspended (platform SaaS non-payment),
     * except super admins and a small read-only allowlist.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || $user->role === UserRole::SuperAdmin) {
            return $next($request);
        }

        $organization = $request->route('organization');
        if (! $organization || $organization->subscription_status !== SubscriptionStatus::Suspended) {
            return $next($request);
        }

        if ($request->isMethod('GET')) {
            $name = $request->route()?->getName();
            if (in_array($name, ['organizations.show', 'organizations.saas-subscription.show'], true)) {
                return $next($request);
            }
        }

        return response()->json([
            'message' => __('This school account is suspended. Contact support or update platform billing.'),
            'code' => 'organization_suspended',
        ], 403);
    }
}
