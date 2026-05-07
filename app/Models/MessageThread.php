<?php

namespace App\Models;

use App\Enums\MessageThreadStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MessageThread extends Model
{
    protected $fillable = [
        'organization_id',
        'child_id',
        'created_by_user_id',
        'subject',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => MessageThreadStatus::class,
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

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'message_thread_participants', 'message_thread_id')
            ->withTimestamps();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ThreadMessage::class, 'message_thread_id')->orderBy('created_at');
    }
}
