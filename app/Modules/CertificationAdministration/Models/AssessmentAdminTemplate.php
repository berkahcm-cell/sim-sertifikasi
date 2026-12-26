<?php

namespace App\Modules\CertificationAdministration\Models;

use App\Models\User;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentAdminTemplate extends ModuleModel
{
    protected $fillable = [
        'code',
        'name',
        'document_type',
        'version',
        'is_active',
        'paper_size',
        'orientation',
        'header_title',
        'header_subtitle',
        'kop_text',
        'header_html',
        'footer_text',
        'logo_path',
        'logo_mime',
        'signer_config',
        'settings',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'is_active' => 'boolean',
            'signer_config' => 'array',
            'settings' => 'array',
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

    public function documents(): HasMany
    {
        return $this->hasMany(AssessmentAdminDocument::class, 'assessment_admin_template_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeForType(Builder $query, string $templateType): Builder
    {
        return $query->where('document_type', $templateType);
    }

    public function orientationLabel(): string
    {
        return $this->orientation === 'landscape' ? 'Lanskap' : 'Potret';
    }
}
