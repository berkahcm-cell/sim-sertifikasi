<?php

namespace App\Modules\Applicants\Support;

use App\Modules\ApplicantManagement\Models\Applicant;
use Illuminate\Support\Carbon;

class ApplicantDataMapper
{
    /** @var list<string> */
    public const IDENTITY_FIELDS = [
        'name',
        'nik',
        'birth_place',
        'birth_date',
        'gender',
        'citizenship',
        'religion',
        'marital_status',
    ];

    /** @var list<string> */
    public const NON_SENSITIVE_FIELDS = [
        'email',
        'phone',
        'whatsapp',
        'address',
        'province',
        'city',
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
        'notes',
    ];

    /** @return array<string, mixed> */
    public static function profileAttributes(array $data): array
    {
        $attributes = [];

        foreach (array_merge(self::IDENTITY_FIELDS, self::NON_SENSITIVE_FIELDS) as $field) {
            if (array_key_exists($field, $data)) {
                $attributes[$field] = self::normalize($field, $data[$field]);
            }
        }

        if (array_key_exists('email', $attributes) && $attributes['email'] !== null) {
            $attributes['email'] = strtolower((string) $attributes['email']);
        }

        return $attributes;
    }

    /** @return array<string, mixed> */
    public static function identityValues(Applicant $applicant): array
    {
        $values = [];

        foreach (self::IDENTITY_FIELDS as $field) {
            $value = $applicant->{$field};
            $values[$field] = self::normalize($field, $value instanceof Carbon ? $value->format('Y-m-d') : $value);
        }

        return $values;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function identityFromInput(array $data, ?Applicant $applicant = null): array
    {
        $values = $applicant ? self::identityValues($applicant) : array_fill_keys(self::IDENTITY_FIELDS, null);

        foreach (self::IDENTITY_FIELDS as $field) {
            if (array_key_exists($field, $data)) {
                $values[$field] = self::normalize($field, $data[$field]);
            }
        }

        if (array_key_exists('citizenship', $values) && $values['citizenship'] === null) {
            $values['citizenship'] = 'WNI';
        }

        return $values;
    }

    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     * @return array<string, array{old: mixed, new: mixed}>
     */
    public static function changes(array $old, array $new): array
    {
        $changes = [];

        foreach (self::IDENTITY_FIELDS as $field) {
            $before = $old[$field] ?? null;
            $after = $new[$field] ?? null;

            if ((string) ($before ?? '') !== (string) ($after ?? '')) {
                $changes[$field] = ['old' => $before, 'new' => $after];
            }
        }

        return $changes;
    }

    /** @return array<string, mixed> */
    public static function auditValues(Applicant|array $applicant): array
    {
        $values = $applicant instanceof Applicant ? self::identityValues($applicant) : $applicant;
        $values['nik'] = self::maskNik($values['nik'] ?? null);

        return array_merge($values, [
            'email' => $applicant instanceof Applicant ? $applicant->email : null,
            'phone' => $applicant instanceof Applicant ? $applicant->phone : null,
            'whatsapp' => $applicant instanceof Applicant ? $applicant->whatsapp : null,
            'education_level' => $applicant instanceof Applicant ? $applicant->education_level : null,
            'program_study' => $applicant instanceof Applicant ? $applicant->program_study : null,
            'graduation_year' => $applicant instanceof Applicant ? $applicant->graduation_year : null,
            'diploma_number' => $applicant instanceof Applicant ? $applicant->diploma_number : null,
            'occupation' => $applicant instanceof Applicant ? $applicant->occupation : null,
            'employment_status' => $applicant instanceof Applicant ? $applicant->employment_status : null,
            'employment_field' => $applicant instanceof Applicant ? $applicant->employment_field : null,
            'institution_name' => $applicant instanceof Applicant ? $applicant->institution_name : null,
            'company_address' => $applicant instanceof Applicant ? $applicant->company_address : null,
            'position' => $applicant instanceof Applicant ? $applicant->position : null,
            'work_experience' => $applicant instanceof Applicant ? $applicant->work_experience : null,
            'profile_status' => $applicant instanceof Applicant ? $applicant->profile_status?->value : null,
            'is_active' => $applicant instanceof Applicant ? (bool) $applicant->is_active : null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public static function maskValues(array $values): array
    {
        if (array_key_exists('nik', $values)) {
            $values['nik'] = self::maskNik($values['nik']);
        }

        return $values;
    }

    public static function maskNik(mixed $nik): ?string
    {
        if (blank($nik)) {
            return null;
        }

        $nik = (string) $nik;

        return str_repeat('*', max(strlen($nik) - 4, 0)).substr($nik, -4);
    }

    private static function normalize(string $field, mixed $value): mixed
    {
        if ($value instanceof Carbon || $value instanceof \DateTimeInterface) {
            return $field === 'birth_date' ? $value->format('Y-m-d') : $value->format('Y-m-d');
        }

        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
