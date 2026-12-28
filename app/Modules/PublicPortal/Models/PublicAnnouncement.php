<?php

namespace App\Modules\PublicPortal\Models;

use App\Models\User;
use App\Modules\PublicPortal\Models\Concerns\HasPublicationStatus;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PublicAnnouncement extends ModuleModel
{
    use HasPublicationStatus;

    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'body',
        'is_featured',
        'status',
        'published_at',
        'expires_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where(function (Builder $query): void {
            $query->whereNull('expires_at')
                ->orWhere('expires_at', '>', now('Asia/Jakarta'));
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
