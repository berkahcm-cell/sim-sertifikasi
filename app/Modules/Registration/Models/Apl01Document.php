<?php

namespace App\Modules\Registration\Models;

use App\Enums\DocumentStatus;
use App\Models\User;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Apl01Document extends ModuleModel
{
    protected $fillable = [
        'registration_id',
        'apl01_form_id',
        'apl01_requirement_id',
        'document_type',
        'title',
        'file_path',
        'original_name',
        'mime_type',
        'file_size',
        'checksum',
        'version',
        'is_current',
        'status',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => DocumentStatus::class,
            'is_current' => 'boolean',
            'version' => 'integer',
            'file_size' => 'integer',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function apl01Form(): BelongsTo
    {
        return $this->belongsTo(Apl01Form::class);
    }

    public function requirement(): BelongsTo
    {
        return $this->belongsTo(Apl01Requirement::class, 'apl01_requirement_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(DocumentVerification::class);
    }

    public function latestVerification(): HasOne
    {
        return $this->hasOne(DocumentVerification::class)->latestOfMany();
    }

    public function scopeCurrent(Builder $query): Builder
    {
        return $query->where('is_current', true);
    }

    public function isPreviewable(): bool
    {
        return in_array($this->mime_type, ['application/pdf', 'image/jpeg', 'image/png'], true);
    }
}
