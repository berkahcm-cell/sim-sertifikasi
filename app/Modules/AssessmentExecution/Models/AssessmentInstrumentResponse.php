<?php

namespace App\Modules\AssessmentExecution\Models;

use App\Models\User;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentInstrumentResponse extends ModuleModel
{
    protected $fillable = [
        'assessment_execution_instrument_id',
        'assessment_instrument_item_id',
        'item_snapshot',
        'response_value',
        'notes',
        'filled_by',
        'filled_at',
    ];

    protected function casts(): array
    {
        return [
            'item_snapshot' => 'array',
            'response_value' => 'array',
            'filled_at' => 'datetime',
        ];
    }

    public function executionInstrument(): BelongsTo
    {
        return $this->belongsTo(AssessmentExecutionInstrument::class, 'assessment_execution_instrument_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(AssessmentInstrumentItem::class, 'assessment_instrument_item_id');
    }

    public function filler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'filled_by');
    }
}
