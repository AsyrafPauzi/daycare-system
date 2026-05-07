<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Organization;
use App\Services\InvoiceBillingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(
        private InvoiceBillingService $billing
    ) {}

    public function store(Request $request, Organization $organization, Invoice $invoice): JsonResponse
    {
        abort_if($invoice->organization_id !== $organization->id, 404);
        $this->authorize('recordPayment', $invoice);

        $validated = $request->validate([
            'amount_cents' => ['required', 'integer', 'min:1'],
            'idempotency_key' => ['nullable', 'string', 'max:255'],
            'provider' => ['sometimes', 'string', 'max:32'],
            'meta' => ['nullable', 'array'],
        ]);

        $payment = $this->billing->recordPayment(
            $invoice->fresh(),
            $validated['amount_cents'],
            $request->user(),
            $validated['idempotency_key'] ?? null,
            $validated['provider'] ?? 'manual',
            $validated['meta'] ?? null
        );

        return response()->json($payment->load('invoice:id,status,balance_cents,total_cents'), 201);
    }
}
