<?php

namespace App\Modules\ApplicantManagement\Models;

use App\Enums\ApplicantIdentityChangeStatus;
use App\Enums\ApplicantProfileStatus;
use App\Enums\EntityStatus;
use App\Enums\UserRole;
use App\Models\FileAttachment;
use App\Models\User;
use App\Modules\Applicants\Models\ApplicantIdentityChangeHistory;
use App\Modules\Applicants\Models\ApplicantIdentityChangeRequest;
use App\Modules\Applicants\Services\ApplicantNumberGenerator;
use App\Modules\Certification\Models\Certificate;
use App\Modules\PaymentManagement\Models\Payment;
use App\Modules\Payments\Models\Invoice;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\ScheduleApplicant;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use LogicException;

class Applicant extends ModuleModel
{
    use SoftDeletes;

    protected $fillable = [
        'applicant_number',
        'user_id',
        'nik',
        'name',
        'email',
        'phone',
        'whatsapp',
        'gender',
        'birth_place',
        'birth_date',
        'citizenship',
        'religion',
        'marital_status',
        'address',
        'city',
        'province',
        'district',
        'village',
        'postal_code',
        'education_level',
        'program_study',
        'graduation_year',
        'diploma_number',
        'occupation',
        'employment_status',
        'employment_field',
        'institution_name',
        'company_address',
        'position',
        'work_experience',
        'photo_path',
        'status',
        'profile_status',
        'profile_verified_at',
        'profile_verified_by',
        'profile_revision_notes',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => EntityStatus::class,
            'profile_status' => ApplicantProfileStatus::class,
            'is_active' => 'boolean',
            'birth_date' => 'date',
            'graduation_year' => 'integer',
            'profile_verified_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Applicant $applicant): void {
            if (blank($applicant->applicant_number)) {
                $applicant->applicant_number = app(ApplicantNumberGenerator::class)->generate();
            }

            $applicant->citizenship = $applicant->citizenship ?: 'WNI';
            $applicant->profile_status ??= ApplicantProfileStatus::Draft;
        });

        static::updating(function (Applicant $applicant): void {
            if (! $applicant->isDirty('applicant_number')) {
                return;
            }

            $original = $applicant->getOriginal('applicant_number');

            if (blank($original) || (string) $original === (string) $applicant->applicant_number) {
                return;
            }

            $used = $applicant->registrations()->exists()
                || $applicant->certificates()->exists()
                || $applicant->scheduleApplicants()->exists();

            if ($used) {
                throw new LogicException('Nomor asesi tidak dapat diubah karena sudah digunakan pada transaksi sertifikasi.');
            }
        });
    }

    /**
     * Buat nomor asesi dan simpan baris dalam satu transaksi database.
     *
     * Advisory lock generator bersifat transaction-scoped, sehingga insert
     * harus terjadi di transaksi yang sama dengan pembuatan nomor. Bila Nomor
     * otomatis bentrok dengan transaksi lain (misalnya pada driver non-PostgreSQL
     * atau kondisi balapan langka), percobaan diulang sesuai konfigurasi.
     *
     * @param  array<string, mixed>  $options
     */
    public function save(array $options = []): bool
    {
        if ($this->exists) {
            return parent::save($options);
        }

        $explicitNumber = filled($this->applicant_number);
        $attempts = $explicitNumber ? 1 : max((int) config('sim_serti.applicant_number_max_retries', 5), 1);

        for ($attempt = 1; ; $attempt++) {
            try {
                return DB::transaction(function () use ($options): bool {
                    if (blank($this->applicant_number)) {
                        $this->applicant_number = app(ApplicantNumberGenerator::class)->generate();
                    }

                    return parent::save($options);
                });
            } catch (QueryException $exception) {
                if (! $explicitNumber
                    && $attempt < $attempts
                    && $this->isApplicantNumberConflict($exception)) {
                    $this->applicant_number = null;
                    $this->exists = false;

                    continue;
                }

                throw $exception;
            }
        }
    }

    private function isApplicantNumberConflict(QueryException $exception): bool
    {
        $message = strtolower($exception->getMessage());

        return (string) $exception->getCode() === '23505'
            && (str_contains($message, 'applicant_number')
                || str_contains($message, 'applicants_applicant_number_unique'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'profile_verified_by');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function scheduleApplicants(): HasMany
    {
        return $this->hasMany(ScheduleApplicant::class);
    }

    public function identityChangeRequests(): HasMany
    {
        return $this->hasMany(ApplicantIdentityChangeRequest::class)->latest('id');
    }

    public function identityChangeHistories(): HasMany
    {
        return $this->hasMany(ApplicantIdentityChangeHistory::class)->latest('id');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(FileAttachment::class, 'attachable')->latest('id');
    }

    public function currentDocuments(): MorphMany
    {
        return $this->documents()->where('category', '!=', 'ignored');
    }

    /**
     * Field minimum agar pendaftaran sertifikasi dapat dikirim.
     *
     * @return array<string, string>
     */
    public static function requiredProfileFields(): array
    {
        return [
            'name' => 'Nama lengkap',
            'nik' => 'NIK',
            'birth_place' => 'Tempat lahir',
            'birth_date' => 'Tanggal lahir',
            'gender' => 'Jenis kelamin',
            'citizenship' => 'Kewarganegaraan',
            'address' => 'Alamat',
            'province' => 'Provinsi',
            'city' => 'Kabupaten/Kota',
            'district' => 'Kecamatan',
            'village' => 'Kelurahan/Desa',
            'phone' => 'Nomor telepon/WhatsApp',
            'email' => 'Email',
            'education_level' => 'Pendidikan terakhir',
        ];
    }

    /**
     * @return list<string>
     */
    public function missingProfileFields(): array
    {
        $missing = [];

        foreach (self::requiredProfileFields() as $field => $label) {
            if (blank($this->{$field})) {
                $missing[] = $label;
            }
        }

        return $missing;
    }

    public function isProfileComplete(): bool
    {
        return $this->missingProfileFields() === [];
    }

    public function hasPendingIdentityRequest(): bool
    {
        return $this->identityChangeRequests()
            ->where('status', ApplicantIdentityChangeStatus::Pending->value)
            ->exists();
    }

    /**
     * NIK selalu disamarkan pada daftar. Hanya role yang berkepentingan
     * (Superadmin dan Admin LSP) yang boleh melihat nilai penuh.
     */
    public function maskedNik(): ?string
    {
        if (blank($this->nik)) {
            return null;
        }

        $nik = (string) $this->nik;

        return str_repeat('*', max(strlen($nik) - 4, 0)).substr($nik, -4);
    }

    public function nikFor(User $viewer): ?string
    {
        if (blank($this->nik)) {
            return null;
        }

        return $this->canViewFullNik($viewer) ? $this->nik : $this->maskedNik();
    }

    public function canViewFullNik(User $viewer): bool
    {
        return $viewer->hasAnyRole([
            UserRole::Superadmin->value,
            UserRole::AdminLsp->value,
        ]);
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
                ->orWhere('nik', 'ilike', "%{$term}%")
                ->orWhere('email', 'ilike', "%{$term}%")
                ->orWhere('applicant_number', 'ilike', "%{$term}%");
        });
    }
}
