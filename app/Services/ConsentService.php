<?php

namespace App\Services;

use App\Models\Child;
use App\Models\ConsentType;
use App\Models\Guardian;
use App\Models\User;

class ConsentService
{
    public const MEDIA_PUBLISH_KEY = 'media_publish';

    public function activeMediaConsentForGuardian(Child $child, Guardian $guardian): bool
    {
        $type = ConsentType::query()
            ->where('organization_id', $child->organization_id)
            ->where('key', self::MEDIA_PUBLISH_KEY)
            ->orderByDesc('version')
            ->first();

        if (! $type) {
            return false;
        }

        $record = $type->records()
            ->where('child_id', $child->id)
            ->where('guardian_id', $guardian->id)
            ->first();

        return $record
            && $record->granted_at
            && ! $record->withdrawn_at;
    }

    public function parentUserHasMediaConsentForChild(User $user, Child $child): bool
    {
        $guardian = $user->guardianProfile;
        if (! $guardian) {
            return false;
        }

        return $this->activeMediaConsentForGuardian($child, $guardian);
    }
}
