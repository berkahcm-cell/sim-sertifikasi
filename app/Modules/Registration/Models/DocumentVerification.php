<?php

namespace App\Modules\Registration\Models;

use App\Enums\DocumentStatus;
use App\Models\User;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentVerification extends ModuleModel
{
    protected $fillable = [
        'apl01_document_id',
        'verified_by',
        'status',
        'notes',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => DocumentStatus::class,
            'verified_at' => 'datetime',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Apl01Document::class, 'apl01_document_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
