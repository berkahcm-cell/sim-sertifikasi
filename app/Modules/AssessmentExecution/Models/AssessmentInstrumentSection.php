<?php

namespace App\Modules\AssessmentExecution\Models;

use App\Modules\SchemeManagement\Models\AssessmentInstrument;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentInstrumentSection extends ModuleModel
{
    protected $fillable = [
        'assessment_instrument_id',
        'title',
        'description',
        'sequence',
        'is_required',
    ];

    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'is_required' => 'boolean',
        ];
    }

    public function instrument(): BelongsTo
    {
        return $this->belongsTo(AssessmentInstrument::class, 'assessment_instrument_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(AssessmentInstrumentItem::class, 'assessment_instrument_section_id')
            ->orderBy('sequence')
            ->orderBy('id');
    }
}
