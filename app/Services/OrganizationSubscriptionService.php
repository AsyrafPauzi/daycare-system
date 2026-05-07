<?php

namespace App\Services;

use App\Enums\SubscriptionStatus;
use App\Models\Organization;

class OrganizationSubscriptionService
{
    public function markPastDue(Organization $organization): void
    {
        $organization->update([
            'subscription_status' => SubscriptionStatus::PastDue,
        ]);
    }

    public function suspend(Organization $organization): void
    {
        $organization->update([
            'subscription_status' => SubscriptionStatus::Suspended,
        ]);
    }

    public function reactivate(Organization $organization): void
    {
        $organization->update([
            'subscription_status' => SubscriptionStatus::Active,
        ]);
    }

    public function applyFromWebhook(Organization $organization, string $eventType, bool $suspendAfterFailure): void
    {
        if ($eventType === 'invoice.paid') {
            $this->reactivate($organization);

            return;
        }

        if (in_array($eventType, ['invoice.payment_failed', 'customer.subscription.updated'], true)) {
            $this->markPastDue($organization);
        }

        if ($suspendAfterFailure && in_array($eventType, ['invoice.payment_failed', 'customer.subscription.deleted'], true)) {
            $this->suspend($organization);
        }
    }
}
