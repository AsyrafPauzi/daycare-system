<?php

namespace App\Models;

use App\Enums\AttendanceEventType;
use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceEvent extends Model
{
    protected $fillable = [
        'organization_id',
        'child_id',
        'branch_id',
        'room_id',
        'actor_user_id',
        'actor_role',
        'event_type',
        'occurred_at',
        'assisted_reason',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'event_type' => AttendanceEventType::class,
            'actor_role' => UserRole::class,
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
