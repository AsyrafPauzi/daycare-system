<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MyInvoicesController extends Controller
{
    public function index(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize('viewMyFamilyInvoices', $organization);

        $guardian = $request->user()->guardianProfile;
        if (! $guardian) {
            return response()->json(['data' => []]);
        }

        $familyIds = $guardian->families()
            ->where('organization_id', $organization->id)
            ->pluck('families.id');

        $invoices = Invoice::query()
            ->where('organization_id', $organization->id)
            ->whereIn('family_id', $familyIds)
            ->with(['lines', 'payments' => fn ($q) => $q->where('status', PaymentStatus::Completed)])
            ->orderByDesc('issued_at')
            ->orderByDesc('created_at')
            ->paginate(min((int) $request->query('per_page', 25), 100));

        return response()->json($invoices);
    }
}
