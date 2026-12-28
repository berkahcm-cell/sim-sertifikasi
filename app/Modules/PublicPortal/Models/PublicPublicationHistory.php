<?php

namespace App\Modules\PublicPortal\Models;

use App\Models\User;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PublicPublicationHistory extends ModuleModel
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'publication_type',
        'publication_id',
        'action',
        'old_status',
        'new_status',
        'note',
        'actor_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
