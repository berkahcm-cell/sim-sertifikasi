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
        'status',
        'issued_at',
        'valid_from',
        'valid_until',
        'file_path',
        'qr_code_path',
        'verification_code',
        'verification_url',
        'issued_by',
        'revoked_at',
        'revocation_reason',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'status' => CertificateStatus::class,
            'issued_at' => 'datetime',
            'valid_from' => 'date',
            'valid_until' => 'date',
            'revoked_at' => 'datetime',
            'metadata' => 'array',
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

    public function verifications(): HasMany
    {
        return $this->hasMany(CertificateVerification::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', CertificateStatus::Active->value);
    }
}
