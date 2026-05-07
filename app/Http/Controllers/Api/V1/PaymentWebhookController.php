<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Placeholder for Stripe (or other PSP) webhooks — verify signatures in production.
 */
class PaymentWebhookController extends Controller
{
    public function stripe(Request $request): JsonResponse
    {
        // When integrating: validate Stripe-Signature with config('services.stripe.webhook_secret')
        return response()->json([
            'received' => true,
            'idempotency_hint' => $request->header('Stripe-Signature') ? 'present' : 'absent',
        ]);
    }
}
