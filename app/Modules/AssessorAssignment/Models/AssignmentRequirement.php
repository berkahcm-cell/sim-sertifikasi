<?php

namespace App\Modules\AssessorAssignment\Models;

use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssignmentRequirement extends ModuleModel
{
    protected $table = 'assignment_requirements';

    public const DEFAULT_MINIMUM_ASSESSORS = 1;

    protected $fillable = [
        'assessment_schedule_id',
        'minimum_assessor_count',
        'required_lead_assessor',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'minimum_assessor_count' => 'integer',
            'required_lead_assessor' => 'boolean',
        ];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(AssessmentSchedule::class, 'assessment_schedule_id');
    }

    /**
     * Nilai efektif ketika Admin LSP belum mengatur kebutuhan khusus.
     *
     * @return array{minimum_assessor_count: int, required_lead_assessor: bool, notes: string|null}
     */
    public static function defaults(): array
    {
        return [
            'minimum_assessor_count' => self::DEFAULT_MINIMUM_ASSESSORS,
            'required_lead_assessor' => true,
            'notes' => null,
        ];
    }
}
