<?php

namespace App\Modules\AssessmentResults\Models;

use App\Models\User;
use App\Modules\Assessment\Models\AssessmentEvidence;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentResultEvidence extends ModuleModel
{
    /**
     * "Evidence" dianggap uncountable oleh inflector Laravel sehingga nama
     * tabel perlu ditetapkan eksplisit.
     */
    protected $table = 'assessment_result_evidences';

    protected $fillable = [
        'assessment_result_detail_id',
        'assessment_evidence_id',
        'relevance_notes',
        'created_by',
    ];

    public function detail(): BelongsTo
    {
        return $this->belongsTo(AssessmentResultDetail::class, 'assessment_result_detail_id');
    }

    public function evidence(): BelongsTo
    {
        return $this->belongsTo(AssessmentEvidence::class, 'assessment_evidence_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
