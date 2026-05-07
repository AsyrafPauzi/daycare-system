<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ConsentType;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConsentTypeController extends Controller
{
    public function index(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize('view', $organization);

        $types = ConsentType::query()
            ->where('organization_id', $organization->id)
            ->orderBy('key')
            ->orderByDesc('version')
            ->get();

        return response()->json(['data' => $types]);
    }
}
