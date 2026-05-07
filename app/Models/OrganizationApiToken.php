<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganizationApiToken extends Model
{
    protected $fillable = [
        'organization_id',
        'name',
        'token_hash',
        'abilities',
        'last_used_at',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'abilities' => 'array',
            'last_used_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public static function hashPlainToken(string $plain): string
    {
        return hash('sha256', $plain);
    }

    /**
     * Partner token scopes (MVP). All requests must match a subset of these.
     *
     * @return list<string>
     */
    public static function allowedAbilities(): array
    {
        return [
            'children_read',
            'attendance_export',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function hasAbility(string $ability): bool
    {
        return in_array($ability, $this->abilities ?? [], true);
    }

    public function hasAllAbilities(array $required): bool
    {
        foreach ($required as $a) {
            if (! $this->hasAbility($a)) {
                return false;
            }
        }

        return true;
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }
}
