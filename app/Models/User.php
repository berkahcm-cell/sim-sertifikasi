<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Registration\Models\Apl01Document;
use App\Modules\Registration\Models\DocumentVerification;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Models\Assessor;
use App\Modules\UserManagement\Models\UserLoginLog;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'mitra_id',
        'tuk_id',
        'phone',
        'photo_path',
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

    public function loginLogs(): HasMany
    {
        return $this->hasMany(UserLoginLog::class);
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

    public function preferredRole(): ?UserRole
    {
        $name = $this->roles->first()?->name;

        return $name ? UserRole::tryFrom($name) : null;
    }

    public function roleLabel(): string
    {
        return $this->preferredRole()?->label() ?? 'Tanpa role';
    }

    public function isSuperadmin(): bool
    {
        return $this->hasRole(UserRole::Superadmin->value);
    }

    public function canManageUsers(): bool
    {
        return $this->hasAnyRole([
            UserRole::Superadmin->value,
            UserRole::AdminLsp->value,
        ]);
    }

    public function profilePhotoUrl(): ?string
    {
        if (blank($this->photo_path)) {
            return null;
        }

        return route('profile.photo');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term): void {
            $query->where('name', 'ilike', "%{$term}%")
                ->orWhere('email', 'ilike', "%{$term}%")
                ->orWhere('username', 'ilike', "%{$term}%")
                ->orWhere('phone', 'ilike', "%{$term}%");
        });
    }
}
