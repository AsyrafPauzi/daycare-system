<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Branch;
use App\Models\Child;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class TenantMeteringService
{
    /**
     * @return array{branch_count: int, active_children_count: int, staff_users_count: int}
     */
    public function usage(Organization $organization): array
    {
        return [
            'branch_count' => Branch::query()->where('organization_id', $organization->id)->count(),
            'active_children_count' => Child::query()
                ->where('organization_id', $organization->id)
                ->whereHas('enrollments', fn ($q) => $q->where('status', 'active'))
                ->count(),
            'staff_users_count' => User::query()
                ->where('organization_id', $organization->id)
                ->whereIn('role', [
                    UserRole::CenterAdmin,
                    UserRole::BranchAdmin,
                    UserRole::Teacher,
                    UserRole::Finance,
                    UserRole::Registrar,
                ])
                ->count(),
        ];
    }

    /**
     * @return array<int, array{code: string, message: string, limit: int|null, current: int}>
     */
    public function planViolations(Organization $organization): array
    {
        $plan = $organization->saasPlan;
        if (! $plan) {
            return [];
        }

        $usage = $this->usage($organization);
        $violations = [];

        if ($plan->max_branches !== null && $usage['branch_count'] > $plan->max_branches) {
            $violations[] = [
                'code' => 'branches_over_limit',
                'message' => __('Branch count exceeds plan limit.'),
                'limit' => $plan->max_branches,
                'current' => $usage['branch_count'],
            ];
        }

        if ($plan->max_active_children !== null && $usage['active_children_count'] > $plan->max_active_children) {
            $violations[] = [
                'code' => 'children_over_limit',
                'message' => __('Active enrolled children exceed plan limit.'),
                'limit' => $plan->max_active_children,
                'current' => $usage['active_children_count'],
            ];
        }

        if ($plan->max_staff_users !== null && $usage['staff_users_count'] > $plan->max_staff_users) {
            $violations[] = [
                'code' => 'staff_over_limit',
                'message' => __('Staff user count exceeds plan limit.'),
                'limit' => $plan->max_staff_users,
                'current' => $usage['staff_users_count'],
            ];
        }

        return $violations;
    }

    public function assertCanAddBranch(Organization $organization): void
    {
        $plan = $organization->saasPlan;
        if (! $plan || $plan->max_branches === null) {
            return;
        }

        $count = Branch::query()->where('organization_id', $organization->id)->count();
        if ($count >= $plan->max_branches) {
            throw ValidationException::withMessages([
                'branch' => [__('Maximum number of branches for your plan has been reached.')],
            ]);
        }
    }
}
