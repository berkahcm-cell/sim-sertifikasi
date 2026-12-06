<?php

namespace App\Modules\Assessment\Models;

use App\Models\User;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentEvidence extends ModuleModel
{
    protected $fillable = [
        'assessment_id',
        'assessment_item_id',
        'type',
        'title',
        'content',
        'file_path',
        'original_name',
        'mime_type',
        'file_size',
        'checksum',
        'uploaded_by',
        'captured_at',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'captured_at' => 'datetime',
        ];
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(AssessmentItem::class, 'assessment_item_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
