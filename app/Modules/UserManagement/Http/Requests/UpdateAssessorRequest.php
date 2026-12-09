<?php

namespace App\Modules\UserManagement\Http\Requests;

use App\Enums\AssessorStatus;
use App\Modules\UserManagement\Models\Assessor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAssessorRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Assessor $assessor */
        $assessor = $this->route('assessor');

        return $this->user()?->can('update', $assessor) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Assessor $assessor */
        $assessor = $this->route('assessor');

        return [
            'user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->whereNull('deleted_at'),
                Rule::unique('assessors', 'user_id')->ignore($assessor->getKey()),
            ],
            'mitra_id' => ['nullable', 'integer', Rule::exists('mitras', 'id')->whereNull('deleted_at')],
            'tuk_id' => ['nullable', 'integer', Rule::exists('tuks', 'id')->whereNull('deleted_at')],
            'registration_number' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('assessors', 'registration_number')->ignore($assessor->getKey()),
            ],
            'name' => ['required', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'regex:/^[0-9+\-()\s.]{6,30}$/'],
            'national_id' => [
                'nullable',
                'digits_between:8,32',
                Rule::unique('assessors', 'national_id')->ignore($assessor->getKey()),
            ],
            'address' => ['nullable', 'string', 'max:1000'],
            'certificate_number' => ['nullable', 'string', 'max:100'],
            'certified_at' => ['nullable', 'date'],
            'certificate_expires_at' => ['nullable', 'date', 'after_or_equal:certified_at'],
            'status' => ['nullable', Rule::in(AssessorStatus::values())],
            'is_active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'user_id' => 'akun pengguna',
            'mitra_id' => 'mitra',
            'tuk_id' => 'TUK',
            'registration_number' => 'nomor registrasi asesor',
            'name' => 'nama lengkap',
            'title' => 'gelar',
            'email' => 'email',
            'phone' => 'telepon',
            'national_id' => 'nomor identitas',
            'address' => 'alamat',
            'certificate_number' => 'nomor sertifikat asesor',
            'certified_at' => 'tanggal sertifikasi',
            'certificate_expires_at' => 'tanggal akhir sertifikat',
            'status' => 'status',
            'notes' => 'catatan internal',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'registration_number' => $this->filled('registration_number')
                ? strtoupper(trim((string) $this->input('registration_number')))
                : null,
            'email' => $this->filled('email') ? strtolower(trim((string) $this->input('email'))) : null,
        ]);
    }
}
