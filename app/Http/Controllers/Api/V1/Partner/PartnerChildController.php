<?php

namespace App\Http\Controllers\Api\V1\Partner;

use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PartnerChildController extends Controller
{
    public function index(Request $request, Organization $organization): JsonResponse
    {
        $perPage = min(max((int) $request->query('per_page', 50), 1), 100);

        $paginator = Child::query()
            ->where('organization_id', $organization->id)
            ->with([
                'enrollments' => fn ($q) => $q->where('status', 'active'),
                'enrollments.branch:id,name,code',
                'enrollments.room:id,name',
            ])
            ->orderBy('first_name')
            ->paginate($perPage);

        return response()->json($paginator);
    }
}
