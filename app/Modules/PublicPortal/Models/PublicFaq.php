<?php

namespace App\Modules\PublicPortal\Models;

use App\Models\User;
use App\Modules\PublicPortal\Models\Concerns\HasPublicationStatus;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PublicFaq extends ModuleModel
{
    use HasPublicationStatus;

    protected $fillable = [
        'question',
        'answer',
        'category',
        'sort_order',
        'status',
        'published_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'published_at' => 'datetime',
        ];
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
