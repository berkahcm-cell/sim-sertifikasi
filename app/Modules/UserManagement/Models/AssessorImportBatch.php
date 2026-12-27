<?php

namespace App\Modules\UserManagement\Models;

use App\Models\User;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Batch impor asesor disimpan pada ledger impor yang sama dengan asesi
 * (`applicant_import_batches`) agar mekanisme, metadata, dan audit konsisten
 * tanpa membuat tabel riwayat impor kedua.
 */
class AssessorImportBatch extends ModuleModel
{
    protected $table = 'applicant_import_batches';

    protected $fillable = [
        'import_type',
        'token',
        'user_id',
        'original_name',
        'original_extension',
        'mime_type',
        'file_size',
        'disk',
        'path',
        'report_path',
        'status',
        'mode',
        'mapping',
        'options',
        'total_rows',
        'imported_rows',
        'updated_rows',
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
            'mapping' => 'array',
            'options' => 'array',
            'completed_at' => 'datetime',
            'total_rows' => 'integer',
            'imported_rows' => 'integer',
            'updated_rows' => 'integer',
            'skipped_rows' => 'integer',
            'error_rows' => 'integer',
            'file_size' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::addGlobalScope('assessor_import_type', function (Builder $builder): void {
            $builder->where($builder->getModel()->getTable().'.import_type', 'assessor');
        });

        static::creating(function (self $batch): void {
            $batch->import_type = 'assessor';
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
