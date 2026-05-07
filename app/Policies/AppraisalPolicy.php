<?php

namespace App\Policies;

use App\Enums\PublicationStatus;
use App\Enums\UserRole;
use App\Models\Appraisal;
use App\Models\User;

class AppraisalPolicy
{
    public function view(User $user, Appraisal $appraisal): bool
    {
        if ($user->organization_id !== $appraisal->organization_id) {
            return false;
        }

        if ($appraisal->status === PublicationStatus::Published) {
            if ($user->role === UserRole::Parent) {
                return $user->guardianProfile?->children()->where('children.id', $appraisal->child_id)->exists() ?? false;
            }

            return app(ChildPolicy::class)->viewAttendance($user, $appraisal->child);
        }

        return $this->staffCanEdit($user, $appraisal);
    }

    public function viewPdf(User $user, Appraisal $appraisal): bool
    {
        return $appraisal->status === PublicationStatus::Published && $this->view($user, $appraisal);
    }

    public function create(User $user, \App\Models\Child $child): bool
    {
        return app(IncidentPolicy::class)->create($user, $child);
    }

    public function update(User $user, Appraisal $appraisal): bool
    {
        return $this->staffCanEdit($user, $appraisal);
    }

    public function publish(User $user, Appraisal $appraisal): bool
    {
        return $this->staffCanEdit($user, $appraisal);
    }

    private function staffCanEdit(User $user, Appraisal $appraisal): bool
    {
        if ($user->organization_id !== $appraisal->organization_id) {
            return false;
        }

        if (in_array($user->role, [UserRole::CenterAdmin, UserRole::BranchAdmin, UserRole::Registrar], true)) {
            return true;
        }

        if ($user->role === UserRole::Teacher) {
            return $appraisal->author_id === $user->id
                || app(ChildPolicy::class)->viewAttendance($user, $appraisal->child);
        }

        return false;
    }
}
