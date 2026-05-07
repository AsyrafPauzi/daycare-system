<?php

namespace App\Models;

use App\Enums\GalleryAlbumStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GalleryAlbum extends Model
{
    protected $fillable = [
        'organization_id',
        'room_id',
        'created_by_user_id',
        'title',
        'album_date',
        'status',
        'released_at',
    ];

    protected function casts(): array
    {
        return [
            'album_date' => 'date',
            'status' => GalleryAlbumStatus::class,
            'released_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(GalleryItem::class)->orderBy('sort_order');
    }
}
