<?php

namespace App\Models;

use App\Enums\SubscriptionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organization extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'billing_email',
        'subscription_status',
        'saas_plan_id',
        'saas_stripe_customer_id',
        'saas_current_period_end',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'subscription_status' => SubscriptionStatus::class,
            'saas_current_period_end' => 'datetime',
        ];
    }

    public function saasPlan(): BelongsTo
    {
        return $this->belongsTo(SaasPlan::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function families(): HasMany
    {
        return $this->hasMany(Family::class);
    }

    public function organizationApiTokens(): HasMany
    {
        return $this->hasMany(OrganizationApiToken::class);
    }
}
