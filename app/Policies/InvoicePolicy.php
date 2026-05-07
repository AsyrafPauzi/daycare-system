<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\User;

class InvoicePolicy
{
    public function viewAny(User $user, Organization $organization): bool
    {
        if ($user->organization_id !== $organization->id) {
            return false;
        }

        return in_array($user->role, [
            UserRole::CenterAdmin,
            UserRole::BranchAdmin,
            UserRole::Finance,
            UserRole::Registrar,
        ], true);
    }

    public function view(User $user, Invoice $invoice): bool
    {
        if ($user->organization_id !== $invoice->organization_id) {
            return false;
        }

        if (in_array($user->role, [
            UserRole::CenterAdmin,
            UserRole::BranchAdmin,
            UserRole::Finance,
            UserRole::Registrar,
        ], true)) {
            return true;
        }

        if ($user->role === UserRole::Parent) {
            return $this->parentOwnsFamilyInvoice($user, $invoice);
        }

        return false;
    }

    public function create(User $user, Organization $organization): bool
    {
        return $this->manageInvoices($user, $organization);
    }

    public function update(User $user, Invoice $invoice): bool
    {
        return $this->manageInvoices($user, $invoice->organization);
    }

    public function issue(User $user, Invoice $invoice): bool
    {
        return $this->manageInvoices($user, $invoice->organization);
    }

    public function void(User $user, Invoice $invoice): bool
    {
        return $this->manageInvoices($user, $invoice->organization);
    }

    public function recordPayment(User $user, Invoice $invoice): bool
    {
        return $this->manageInvoices($user, $invoice->organization);
    }

    private function parentOwnsFamilyInvoice(User $user, Invoice $invoice): bool
    {
        $guardian = $user->guardianProfile;
        if (! $guardian) {
            return false;
        }

        return $guardian->families()->whereKey($invoice->family_id)->exists();
    }

    private function manageInvoices(User $user, Organization $organization): bool
    {
        if ($user->organization_id !== $organization->id) {
            return false;
        }

        return in_array($user->role, [UserRole::CenterAdmin, UserRole::Finance], true);
    }
}
