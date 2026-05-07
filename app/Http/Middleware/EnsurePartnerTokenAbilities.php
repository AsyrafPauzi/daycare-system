<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePartnerTokenAbilities
{
    /**
     * Single scope name (no colons — Laravel splits middleware parameters on ":").
     * Use e.g. children_read, attendance_export.
     */
    public function handle(Request $request, Closure $next, string $ability): Response
    {
        $token = $request->attributes->get('partner_token');
        if (! $token || ! $token->hasAbility($ability)) {
            return response()->json([
                'message' => __('This token does not have the required scopes.'),
                'code' => 'insufficient_partner_scope',
                'required' => $ability,
            ], 403);
        }

        return $next($request);
    }
}
