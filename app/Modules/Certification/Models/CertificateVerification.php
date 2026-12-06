<?php

namespace App\Modules\Certification\Models;

use App\Enums\CertificateStatus;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CertificateVerification extends ModuleModel
{
    protected $fillable = [
        'certificate_id',
        'verification_code',
        'result',
        'ip_hash',
        'user_agent_hash',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'result' => CertificateStatus::class,
            'verified_at' => 'datetime',
        ];
    }

    public function certificate(): BelongsTo
    {
        return $this->belongsTo(Certificate::class);
    }
}
