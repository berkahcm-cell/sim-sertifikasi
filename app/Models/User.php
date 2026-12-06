<?php

namespace App\Models;

use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Assessment\Models\AssessmentSchedule;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Registration\Models\Apl01Document;
use App\Modules\Registration\Models\DocumentVerification;
use App\Modules\Registration\Models\Registration;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Models\Assessor;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'mitra_id',
        'tuk_id',
        'phone',
        'position',
        'is_active',
        'last_login_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(Mitra::class);
    }

    public function tuk(): BelongsTo
    {
        return $this->belongsTo(Tuk::class);
    }

    public function assessor(): HasOne
    {
        return $this->hasOne(Assessor::class);
    }

    public function applicant(): HasOne
    {
        return $this->hasOne(Applicant::class);
    }

    public function verifiedRegistrations(): HasMany
    {
        return $this->hasMany(Registration::class, 'verified_by');
    }

    public function uploadedDocuments(): HasMany
    {
        return $this->hasMany(Apl01Document::class, 'uploaded_by');
    }

    public function documentVerifications(): HasMany
    {
        return $this->hasMany(DocumentVerification::class, 'verified_by');
    }

    public function createdSchedules(): HasMany
    {
        return $this->hasMany(AssessmentSchedule::class, 'created_by');
    }

    public function certificationDecisions(): HasMany
    {
        return $this->hasMany(CertificationDecision::class, 'decided_by');
    }

    public function issuedCertificates(): HasMany
    {
        return $this->hasMany(Certificate::class, 'issued_by');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function uploadedAttachments(): HasMany
    {
        return $this->hasMany(FileAttachment::class, 'uploaded_by');
    }
}
