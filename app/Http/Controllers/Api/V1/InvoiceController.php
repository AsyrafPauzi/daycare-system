<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\InvoiceStatus;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Organization;
use App\Services\InvoiceBillingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function __construct(
        private InvoiceBillingService $billing
    ) {}

    public function index(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize('viewSchoolParentBilling', $organization);

        $query = Invoice::query()
            ->where('organization_id', $organization->id)
            ->with(['family:id,name', 'lines'])
            ->orderByDesc('created_at');

        if ($request->filled('family_id')) {
            $query->where('family_id', $request->integer('family_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        return response()->json($query->paginate(min((int) $request->query('per_page', 25), 100)));
    }

    public function store(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize('manageSchoolParentBilling', $organization);

        $validated = $request->validate([
            'family_id' => ['required', 'exists:families,id'],
            'fee_plan_id' => ['nullable', 'exists:fee_plans,id'],
            'due_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        $family = \App\Models\Family::query()->findOrFail($validated['family_id']);
        abort_if($family->organization_id !== $organization->id, 404);

        if (! empty($validated['fee_plan_id'])) {
            $plan = \App\Models\FeePlan::query()->findOrFail($validated['fee_plan_id']);
            abort_if($plan->organization_id !== $organization->id, 404);
        }

        $invoice = Invoice::query()->create([
            'organization_id' => $organization->id,
            'family_id' => $validated['family_id'],
            'fee_plan_id' => $validated['fee_plan_id'] ?? null,
            'invoice_number' => $this->billing->generateInvoiceNumber($organization),
            'status' => InvoiceStatus::Draft,
            'total_cents' => 0,
            'balance_cents' => 0,
            'currency' => 'MYR',
            'due_at' => isset($validated['due_at']) ? $validated['due_at'] : null,
            'notes' => $validated['notes'] ?? null,
        ]);

        return response()->json($invoice->load('family:id,name'), 201);
    }

    public function show(Request $request, Organization $organization, Invoice $invoice): JsonResponse
    {
        abort_if($invoice->organization_id !== $organization->id, 404);
        $this->authorize('view', $invoice);

        return response()->json(
            $invoice->load(['family:id,name', 'lines.child:id,first_name,last_name', 'payments.recordedBy:id,name'])
        );
    }

    public function storeLine(Request $request, Organization $organization, Invoice $invoice): JsonResponse
    {
        abort_if($invoice->organization_id !== $organization->id, 404);
        $this->authorize('update', $invoice);

        if ($invoice->status !== InvoiceStatus::Draft) {
            return response()->json(['message' => 'Lines can only be added to draft invoices.'], 422);
        }

        $validated = $request->validate([
            'description' => ['required', 'string', 'max:500'],
            'quantity' => ['sometimes', 'integer', 'min:1'],
            'unit_amount_cents' => ['required', 'integer', 'min:1'],
            'child_id' => ['nullable', 'exists:children,id'],
        ]);

        if (! empty($validated['child_id'])) {
            $child = \App\Models\Child::query()->findOrFail($validated['child_id']);
            abort_if($child->organization_id !== $organization->id, 404);
            abort_if($child->family_id !== $invoice->family_id, 422);
        }

        $qty = $validated['quantity'] ?? 1;
        $unit = $validated['unit_amount_cents'];
        $lineTotal = $qty * $unit;

        $line = InvoiceLine::query()->create([
            'invoice_id' => $invoice->id,
            'child_id' => $validated['child_id'] ?? null,
            'description' => $validated['description'],
            'quantity' => $qty,
            'unit_amount_cents' => $unit,
            'line_total_cents' => $lineTotal,
        ]);

        $this->billing->recalculateDraftTotals($invoice->fresh());

        return response()->json($line, 201);
    }

    public function issue(Request $request, Organization $organization, Invoice $invoice): JsonResponse
    {
        abort_if($invoice->organization_id !== $organization->id, 404);
        $this->authorize('issue', $invoice);

        $this->billing->issue($invoice->fresh());

        return response()->json($invoice->fresh()->load(['lines', 'family:id,name']));
    }

    public function void(Request $request, Organization $organization, Invoice $invoice): JsonResponse
    {
        abort_if($invoice->organization_id !== $organization->id, 404);
        $this->authorize('void', $invoice);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $this->billing->void($invoice->fresh(), $validated['reason']);

        return response()->json($invoice->fresh());
    }
}
