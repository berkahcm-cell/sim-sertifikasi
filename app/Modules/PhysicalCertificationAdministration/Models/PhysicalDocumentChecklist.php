<?php

namespace App\Modules\PhysicalCertificationAdministration\Models;

use App\Models\User;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PhysicalDocumentChecklist extends ModuleModel
{
    protected $fillable = [
        'assessment_schedule_id', 'checklist_type', 'title', 'scheme_id',
        'activity_type', 'status', 'notes', 'created_by', 'updated_by', 'finalized_at',
    ];

    protected function casts(): array
    {
        return ['finalized_at' => 'datetime'];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(AssessmentSchedule::class, 'assessment_schedule_id');
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(Scheme::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PhysicalDocumentChecklistItem::class, 'physical_document_checklist_id')->orderBy('sort_order');
    }

    public function isComplete(): bool
    {
        $required = $this->items->where('is_required', true);

        return $required->isNotEmpty() && $required->every(fn ($item) => (bool) $item->is_completed);
    }
}
