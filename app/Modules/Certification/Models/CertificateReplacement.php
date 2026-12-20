<?php

namespace App\Modules\Certification\Models;

use App\Enums\CertificateReplacementStatus;
use App\Models\User;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CertificateReplacement extends ModuleModel
{
    protected $fillable = [
        'certificate_id',
        'replacement_certificate_id',
        'requested_by',
        'reason',
        'status',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
        'completed_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'status' => CertificateReplacementStatus::class,
            'reviewed_at' => 'datetime',
            'completed_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function certificate(): BelongsTo
    {
        return $this->belongsTo(Certificate::class);
    }

    public function replacementCertificate(): BelongsTo
    {
        return $this->belongsTo(Certificate::class, 'replacement_certificate_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
