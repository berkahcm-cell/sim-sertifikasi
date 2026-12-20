<?php

namespace App\Modules\Certification\Models;

use App\Enums\CertificateStatus;
use App\Enums\DecisionStatus;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Registration\Models\Registration;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class Certificate extends ModuleModel
{
    protected $fillable = [
        'certificate_number',
        'certification_decision_id',
        'registration_id',
        'applicant_id',
        'scheme_id',
        'certificate_template_id',
        'template_version',
        'status',
        'issued_at',
        'valid_from',
        'valid_until',
        'expired_at',
        'file_path',
        'pdf_hash',
        'pdf_generated_at',
        'qr_code_path',
        'verification_code',
        'verification_token',
        'verification_url',
        'issued_by',
        'revoked_at',
        'revoked_by',
        'revocation_reason',
        'suspension_reason',
        'suspended_at',
        'suspended_by',
        'activated_at',
        'replaced_at',
        'replacement_of_certificate_id',
        'metadata',
        'snapshot',
    ];

    protected function casts(): array
    {
        return [
            'status' => CertificateStatus::class,
            'issued_at' => 'datetime',
            'valid_from' => 'date',
            'valid_until' => 'date',
            'expired_at' => 'datetime',
            'pdf_generated_at' => 'datetime',
            'revoked_at' => 'datetime',
            'suspended_at' => 'datetime',
            'activated_at' => 'datetime',
            'replaced_at' => 'datetime',
            'metadata' => 'array',
            'snapshot' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $certificate): void {
            if (! $certificate->certification_decision_id) {
                return;
            }

            $decision = CertificationDecision::find($certificate->certification_decision_id);

            if (! $decision || $decision->status !== DecisionStatus::Competent) {
                throw new LogicException(
                    'Sertifikat hanya dapat dibuat dari keputusan sertifikasi berstatus kompeten.'
                );
            }
        });

        static::updating(function (self $certificate): void {
            if ($certificate->getOriginal('snapshot') !== null && $certificate->isDirty('snapshot')) {
                throw new LogicException('Snapshot sertifikat yang telah dibekukan tidak boleh diubah.');
            }

            if ($certificate->getOriginal('pdf_hash') !== null && $certificate->isDirty(['pdf_hash', 'file_path'])) {
                throw new LogicException('Hash dan berkas PDF sertifikat yang telah dikunci tidak boleh diubah.');
            }
        });
    }

    public function decision(): BelongsTo
    {
        return $this->belongsTo(CertificationDecision::class, 'certification_decision_id');
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(Scheme::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(CertificateTemplate::class, 'certificate_template_id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function revokedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    public function suspendedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'suspended_by');
    }

    public function replacementOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replacement_of_certificate_id');
    }

    public function replacements(): HasMany
    {
        return $this->hasMany(CertificateReplacement::class, 'certificate_id');
    }

    public function replacementsMade(): HasMany
    {
        return $this->hasMany(CertificateReplacement::class, 'replacement_certificate_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(CertificateHistory::class);
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(CertificateVerification::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', CertificateStatus::Active->value);
    }
}
