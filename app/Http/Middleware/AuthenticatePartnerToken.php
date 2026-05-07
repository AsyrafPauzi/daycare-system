<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use App\Models\OrganizationApiToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticatePartnerToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $header = $request->bearerToken();
        if (! $header || ! str_starts_with($header, 'dcc_pat_')) {
            return response()->json([
                'message' => __('Invalid or missing partner API token.'),
                'code' => 'invalid_partner_token',
            ], 401);
        }

        $hash = OrganizationApiToken::hashPlainToken($header);
        $record = OrganizationApiToken::query()
            ->where('token_hash', $hash)
            ->whereNull('revoked_at')
            ->first();

        if (! $record) {
            return response()->json([
                'message' => __('Invalid or missing partner API token.'),
                'code' => 'invalid_partner_token',
            ], 401);
        }

        $record->forceFill(['last_used_at' => now()])->saveQuietly();

        $request->attributes->set('partner_token', $record);

        /** @var Organization|null $organization */
        $organization = $request->route('organization');
        if ($organization && $record->organization_id !== $organization->id) {
            return response()->json([
                'message' => __('Partner token does not belong to this organization.'),
                'code' => 'partner_token_organization_mismatch',
            ], 403);
        }

        return $next($request);
    }
}
