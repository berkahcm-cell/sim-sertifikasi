<?php

namespace App\Modules\ApplicantManagement\Models;

use App\Enums\EntityStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\ScheduleApplicant;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Applicant extends ModuleModel
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'nik',
        'name',
        'email',
        'phone',
        'gender',
        'birth_place',
        'birth_date',
        'address',
        'city',
        'province',
        'district',
        'village',
        'postal_code',
        'education_level',
        'occupation',
        'institution_name',
        'position',
        'photo_path',
        'status',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => EntityStatus::class,
            'is_active' => 'boolean',
            'birth_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function scheduleApplicants(): HasMany
    {
        return $this->hasMany(ScheduleApplicant::class);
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
                ->orWhere('email', 'ilike', "%{$term}%");
        });
    }
}
