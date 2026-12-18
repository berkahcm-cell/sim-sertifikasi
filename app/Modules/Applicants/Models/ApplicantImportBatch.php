<?php

namespace App\Modules\Applicants\Models;

use App\Models\User;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicantImportBatch extends ModuleModel
{
    protected $fillable = [
        'token',
        'user_id',
        'original_name',
        'disk',
        'path',
        'status',
        'total_rows',
        'imported_rows',
        'skipped_rows',
        'error_rows',
        'errors',
        'summary',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'errors' => 'array',
            'summary' => 'array',
            'completed_at' => 'datetime',
            'total_rows' => 'integer',
            'imported_rows' => 'integer',
            'skipped_rows' => 'integer',
            'error_rows' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
