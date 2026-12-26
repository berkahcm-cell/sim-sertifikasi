<?php

namespace App\Modules\CertificationAdministration\Models;

use App\Models\User;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentAdminDocumentHistory extends ModuleModel
{
    public $timestamps = false;

    protected $fillable = [
        'assessment_admin_document_id',
        'action',
        'from_status',
        'to_status',
        'version',
        'reason',
        'snapshot',
        'changed_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'snapshot' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(AssessmentAdminDocument::class, 'assessment_admin_document_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
