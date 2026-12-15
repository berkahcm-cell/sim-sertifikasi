<?php

namespace App\Modules\AssessmentExecution\Models;

use App\Models\User;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\SchemeManagement\Models\AssessmentInstrument;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentExecutionInstrument extends ModuleModel
{
    protected $fillable = [
        'assessment_execution_id',
        'assessment_instrument_id',
        'instrument_version',
        'instrument_snapshot',
        'status',
        'filled_by',
        'filled_at',
    ];

    protected function casts(): array
    {
        return [
            'instrument_snapshot' => 'array',
            'filled_at' => 'datetime',
        ];
    }

    public function execution(): BelongsTo
    {
        return $this->belongsTo(Assessment::class, 'assessment_execution_id');
    }

    public function instrument(): BelongsTo
    {
        return $this->belongsTo(AssessmentInstrument::class, 'assessment_instrument_id');
    }

    public function filler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'filled_by');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(AssessmentInstrumentResponse::class);
    }

    public function isComplete(): bool
    {
        $items = collect($this->instrument_snapshot['sections'] ?? [])
            ->flatMap(fn (array $section): array => $section['items'] ?? []);

        if ($items->isEmpty()) {
            return $this->status === 'filled';
        }

        $requiredIds = $items->where('is_required', true)->pluck('id')->all();

        if ($requiredIds === []) {
            return $this->status === 'filled';
        }

        $respondedIds = $this->responses
            ->filter(fn (AssessmentInstrumentResponse $response): bool => $this->hasValue($response))
            ->pluck('assessment_instrument_item_id')
            ->all();

        return array_diff($requiredIds, $respondedIds) === [];
    }

    private function hasValue(AssessmentInstrumentResponse $response): bool
    {
        $value = $response->response_value;

        if (is_array($value)) {
            return $value !== [];
        }

        return $value !== null && $value !== '';
    }
}
