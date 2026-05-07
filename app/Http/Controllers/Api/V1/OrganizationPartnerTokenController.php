<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\OrganizationApiToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class OrganizationPartnerTokenController extends Controller
{
    public function index(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize('managePartnerIntegrations', $organization);

        $tokens = OrganizationApiToken::query()
            ->where('organization_id', $organization->id)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (OrganizationApiToken $t) => [
                'id' => $t->id,
                'name' => $t->name,
                'abilities' => $t->abilities,
                'last_used_at' => $t->last_used_at,
                'revoked_at' => $t->revoked_at,
                'created_at' => $t->created_at,
            ]);

        return response()->json(['data' => $tokens]);
    }

    public function store(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize('managePartnerIntegrations', $organization);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:128'],
            'abilities' => ['required', 'array', 'min:1'],
            'abilities.*' => ['string', Rule::in(OrganizationApiToken::allowedAbilities())],
        ]);

        $plain = 'dcc_pat_'.bin2hex(random_bytes(32));

        $token = OrganizationApiToken::query()->create([
            'organization_id' => $organization->id,
            'name' => $validated['name'],
            'token_hash' => OrganizationApiToken::hashPlainToken($plain),
            'abilities' => array_values(array_unique($validated['abilities'])),
        ]);

        return response()->json([
            'id' => $token->id,
            'name' => $token->name,
            'abilities' => $token->abilities,
            'token' => $plain,
            'message' => 'Store this token securely; it will not be shown again.',
        ], 201);
    }

    public function destroy(Request $request, Organization $organization, OrganizationApiToken $partnerToken): Response
    {
        abort_if($partnerToken->organization_id !== $organization->id, 404);
        $this->authorize('managePartnerIntegrations', $organization);

        $partnerToken->forceFill(['revoked_at' => now()])->save();

        return response()->noContent();
    }
}
