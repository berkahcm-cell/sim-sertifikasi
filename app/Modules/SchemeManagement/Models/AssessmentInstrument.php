<?php

namespace App\Modules\SchemeManagement\Models;

use App\Enums\AssessmentInstrumentStatus;
use App\Enums\AssessmentInstrumentType;
use App\Models\User;
use App\Modules\Assessment\Models\AssessmentItem;
use App\Modules\AssessmentExecution\Models\AssessmentInstrumentSection;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentInstrument extends ModuleModel
{
    protected $fillable = [
        'scheme_id',
        'scheme_version_id',
        'competency_unit_id',
        'competency_element_id',
        'code',
        'title',
        'type',
        'instrument_type',
        'version',
        'status',
        'effective_date',
        'expired_date',
        'description',
        'method',
        'instructions',
        'max_score',
        'weight',
        'sort_order',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'instrument_type' => AssessmentInstrumentType::class,
            'status' => AssessmentInstrumentStatus::class,
            'effective_date' => 'date',
            'expired_date' => 'date',
            'max_score' => 'decimal:2',
            'weight' => 'decimal:2',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(Scheme::class);
    }

    public function schemeVersion(): BelongsTo
    {
        return $this->belongsTo(SchemeVersion::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(CompetencyUnit::class, 'competency_unit_id');
    }

    public function element(): BelongsTo
    {
        return $this->belongsTo(CompetencyElement::class, 'competency_element_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assessmentItems(): HasMany
    {
        return $this->hasMany(AssessmentItem::class);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(AssessmentInstrumentSection::class, 'assessment_instrument_id')
            ->orderBy('sequence')
            ->orderBy('id');
    }

    public function isUsable(): bool
    {
        if ($this->status instanceof AssessmentInstrumentStatus) {
            return $this->status->isUsable();
        }

        // Data lama sebelum Sprint 17 hanya punya kolom is_active.
        return (bool) $this->is_active;
    }

    public function typeLabel(): string
    {
        if ($this->instrument_type instanceof AssessmentInstrumentType) {
            return $this->instrument_type->label();
        }

        return ucfirst((string) ($this->type ?: 'lainnya'));
    }
}
