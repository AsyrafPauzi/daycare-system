<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Organization;
use App\Models\User;

class OrganizationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::SuperAdmin;
    }

    public function view(User $user, Organization $organization): bool
    {
        if ($user->role === UserRole::SuperAdmin) {
            return true;
        }

        return $user->organization_id === $organization->id;
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::SuperAdmin;
    }

    /**
     * List branches / rooms directory for staff operating inside the school.
     */
    public function viewBranchDirectory(User $user, Organization $organization): bool
    {
        if ($user->role === UserRole::SuperAdmin) {
            return true;
        }
        if ($user->organization_id !== $organization->id) {
            return false;
        }

        return $user->role->isSchoolStaff();
    }

    /**
     * Create or update branches (center / branch admin).
     */
    public function manageBranches(User $user, Organization $organization): bool
    {
        if ($user->role === UserRole::SuperAdmin) {
            return true;
        }
        if ($user->organization_id !== $organization->id) {
            return false;
        }

        return in_array($user->role, [UserRole::CenterAdmin, UserRole::BranchAdmin], true);
    }

    /**
     * Create rooms (center / branch admin).
     */
    public function manageRooms(User $user, Organization $organization): bool
    {
        return $this->manageBranches($user, $organization);
    }

    /**
     * Parent: read-only list of own children in this organization.
     */
    public function viewMyChildren(User $user, Organization $organization): bool
    {
        return $user->organization_id === $organization->id
            && $user->role === UserRole::Parent;
    }

    /**
     * Center admin / finance: create fee plans, issue invoices, record payments.
     */
    public function manageSchoolParentBilling(User $user, Organization $organization): bool
    {
        if ($user->organization_id !== $organization->id) {
            return false;
        }

        return in_array($user->role, [UserRole::CenterAdmin, UserRole::Finance], true);
    }

    /**
     * Staff who may list school→parent invoices and fee plans (read-heavy).
     */
    public function viewSchoolParentBilling(User $user, Organization $organization): bool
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

    /**
     * Parent: list invoices for linked families only (scoped in controller).
     */
    public function viewMyFamilyInvoices(User $user, Organization $organization): bool
    {
        return $this->viewMyChildren($user, $organization);
    }

    /**
     * Platform SaaS subscription (metering, plan) — center admin reads own org; super admin all.
     */
    public function viewPlatformSubscription(User $user, Organization $organization): bool
    {
        if ($user->role === UserRole::SuperAdmin) {
            return true;
        }

        return $user->organization_id === $organization->id
            && $user->role === UserRole::CenterAdmin;
    }

    /**
     * Assign plan, change subscription status — super admin only.
     */
    public function managePlatformSubscription(User $user, Organization $organization): bool
    {
        return $user->role === UserRole::SuperAdmin;
    }

    /**
     * Staff: create/manage safety incidents for children they may access.
     */
    public function operateIncidents(User $user, Organization $organization): bool
    {
        if ($user->organization_id !== $organization->id) {
            return false;
        }

        return in_array($user->role, [
            UserRole::CenterAdmin,
            UserRole::BranchAdmin,
            UserRole::Teacher,
            UserRole::Registrar,
        ], true);
    }

    /**
     * Parent: raise a concern ticket about a child.
     */
    public function createConcernTicket(User $user, Organization $organization): bool
    {
        return $user->organization_id === $organization->id && $user->role === UserRole::Parent;
    }

    /**
     * Staff: triage concern tickets.
     */
    public function manageConcernTickets(User $user, Organization $organization): bool
    {
        if ($user->organization_id !== $organization->id) {
            return false;
        }

        return in_array($user->role, [
            UserRole::CenterAdmin,
            UserRole::BranchAdmin,
            UserRole::Registrar,
        ], true);
    }

    /**
     * Parent ↔ staff messaging threads scoped to a child.
     */
    public function useMessageThreads(User $user, Organization $organization): bool
    {
        if ($user->organization_id !== $organization->id) {
            return false;
        }

        return in_array($user->role, [
            UserRole::Parent,
            UserRole::Teacher,
            UserRole::CenterAdmin,
            UserRole::BranchAdmin,
            UserRole::Registrar,
        ], true);
    }

    /**
     * Publish or schedule announcements (org / branch / room targeting).
     */
    public function manageAnnouncements(User $user, Organization $organization): bool
    {
        if ($user->organization_id !== $organization->id) {
            return false;
        }

        return in_array($user->role, [UserRole::CenterAdmin, UserRole::BranchAdmin], true);
    }

    /**
     * Partner / integration API tokens (scoped keys for exports and read-only integrations).
     */
    public function managePartnerIntegrations(User $user, Organization $organization): bool
    {
        if ($user->role === UserRole::SuperAdmin) {
            return true;
        }

        return $user->organization_id === $organization->id
            && $user->role === UserRole::CenterAdmin;
    }
}

