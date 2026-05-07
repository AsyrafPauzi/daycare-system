<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceBillingService
{
    public function generateInvoiceNumber(Organization $organization): string
    {
        $seq = Invoice::query()->where('organization_id', $organization->id)->count() + 1;

        return strtoupper($organization->slug).'-'.now()->format('Y').'-'.str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
    }

    public function recalculateDraftTotals(Invoice $invoice): void
    {
        if ($invoice->status !== InvoiceStatus::Draft) {
            return;
        }

        $total = (int) $invoice->lines()->sum('line_total_cents');
        $invoice->update([
            'total_cents' => $total,
            'balance_cents' => $total,
        ]);
    }

    public function issue(Invoice $invoice): void
    {
        if ($invoice->status !== InvoiceStatus::Draft) {
            throw ValidationException::withMessages([
                'status' => [__('Only draft invoices can be issued.')],
            ]);
        }

        if ($invoice->lines()->count() === 0) {
            throw ValidationException::withMessages([
                'lines' => [__('Add at least one line item before issuing.')],
            ]);
        }

        $this->recalculateDraftTotals($invoice);
        $invoice->refresh();

        $invoice->update([
            'status' => InvoiceStatus::Issued,
            'issued_at' => now(),
            'balance_cents' => $invoice->total_cents,
        ]);
    }

    public function void(Invoice $invoice, string $reason): void
    {
        if ($invoice->status === InvoiceStatus::Void) {
            throw ValidationException::withMessages([
                'status' => [__('Invoice is already void.')],
            ]);
        }

        if ($invoice->totalPaidCents() > 0) {
            throw ValidationException::withMessages([
                'status' => [__('Cannot void an invoice with recorded payments (refunds are not implemented in this phase).')],
            ]);
        }

        $invoice->update([
            'status' => InvoiceStatus::Void,
            'voided_at' => now(),
            'void_reason' => $reason,
            'balance_cents' => 0,
        ]);
    }

    public function recordPayment(
        Invoice $invoice,
        int $amountCents,
        User $user,
        ?string $idempotencyKey = null,
        string $provider = 'manual',
        ?array $meta = null
    ): Payment {
        if ($idempotencyKey) {
            $existing = Payment::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing;
            }
        }

        if (! in_array($invoice->status, [InvoiceStatus::Issued, InvoiceStatus::PartiallyPaid], true)) {
            throw ValidationException::withMessages([
                'invoice' => [__('Payments can only be recorded against issued invoices with an open balance.')],
            ]);
        }

        if ($amountCents <= 0) {
            throw ValidationException::withMessages([
                'amount_cents' => [__('Amount must be positive.')],
            ]);
        }

        if ($amountCents > $invoice->balance_cents) {
            throw ValidationException::withMessages([
                'amount_cents' => [__('Amount exceeds remaining balance.')],
            ]);
        }

        return DB::transaction(function () use ($invoice, $amountCents, $user, $idempotencyKey, $provider, $meta) {
            $payment = Payment::query()->create([
                'invoice_id' => $invoice->id,
                'amount_cents' => $amountCents,
                'currency' => $invoice->currency,
                'status' => PaymentStatus::Completed,
                'provider' => $provider,
                'idempotency_key' => $idempotencyKey,
                'meta' => $meta,
                'paid_at' => now(),
                'recorded_by_user_id' => $user->id,
            ]);

            $newBalance = $invoice->balance_cents - $amountCents;
            $newStatus = $newBalance === 0 ? InvoiceStatus::Paid : InvoiceStatus::PartiallyPaid;

            $invoice->update([
                'balance_cents' => $newBalance,
                'status' => $newStatus,
            ]);

            return $payment->fresh();
        });
    }
}
