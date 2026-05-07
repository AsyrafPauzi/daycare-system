<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SaasPlan;
use Illuminate\Http\JsonResponse;

class SaasPlanController extends Controller
{
    public function index(): JsonResponse
    {
        $this->authorize('viewAny', SaasPlan::class);

        $plans = SaasPlan::query()
            ->where('is_active', true)
            ->orderBy('price_cents')
            ->get();

        return response()->json(['data' => $plans]);
    }
}
