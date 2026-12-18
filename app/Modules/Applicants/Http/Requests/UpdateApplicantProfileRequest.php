<?php

namespace App\Modules\Applicants\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateApplicantProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $applicantId = $this->user()?->applicant?->getKey();

        return [
            // Non-sensitive fields: dapat diubah langsung oleh Asesi.
            'email' => ['required', 'email', 'max:150', Rule::unique('applicants', 'email')->ignore($applicantId)],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{8,30}$/'],
            'whatsapp' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{8,30}$/'],
            'address' => ['required', 'string', 'max:500'],
            'province' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:100'],
            'village' => ['required', 'string', 'max:100'],
            'postal_code' => ['nullable', 'digits:5'],
            'education_level' => ['required', Rule::in(array_keys((array) config('sim_serti.applicant_education_levels', [])))],
            'program_study' => ['nullable', 'string', 'max:150'],
            'graduation_year' => ['nullable', 'integer', 'min:1950', 'max:'.(int) date('Y')],
            'diploma_number' => ['nullable', 'string', 'max:100'],
            'occupation' => ['nullable', 'string', 'max:100'],
            'employment_status' => ['nullable', Rule::in(array_keys((array) config('sim_serti.applicant_employment_statuses', [])))],
            'employment_field' => ['nullable', 'string', 'max:150'],
            'institution_name' => ['nullable', 'string', 'max:150'],
            'company_address' => ['nullable', 'string', 'max:500'],
            'position' => ['nullable', 'string', 'max:100'],
            'work_experience' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],

            // Sensitive identity fields: bila berbeda akan menjadi permintaan.
            'name' => ['nullable', 'string', 'max:150'],
            'nik' => ['nullable', 'digits:16', Rule::unique('applicants', 'nik')->ignore($applicantId)],
            'birth_place' => ['nullable', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', Rule::in(['L', 'P'])],
            'citizenship' => ['nullable', Rule::in(array_keys((array) config('sim_serti.applicant_citizenships', ['WNI' => 'WNI'])))],
            'religion' => ['nullable', Rule::in(array_keys((array) config('sim_serti.applicant_religions', [])))],
            'marital_status' => ['nullable', Rule::in(array_keys((array) config('sim_serti.applicant_marital_statuses', [])))],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama lengkap',
            'nik' => 'NIK',
            'email' => 'email',
            'phone' => 'nomor telepon/WhatsApp',
            'gender' => 'jenis kelamin',
            'birth_place' => 'tempat lahir',
            'birth_date' => 'tanggal lahir',
            'citizenship' => 'kewarganegaraan',
            'religion' => 'agama',
            'marital_status' => 'status pernikahan',
            'address' => 'alamat',
            'province' => 'provinsi',
            'city' => 'kabupaten/kota',
            'district' => 'kecamatan',
            'village' => 'kelurahan/desa',
            'postal_code' => 'kode pos',
            'education_level' => 'pendidikan terakhir',
            'occupation' => 'pekerjaan',
            'institution_name' => 'instansi/perusahaan',
            'position' => 'jabatan',
            'reason' => 'alasan perubahan identitas',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nik.digits' => 'NIK harus terdiri dari 16 digit angka.',
            'postal_code.digits' => 'Kode pos harus terdiri dari 5 digit angka.',
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, tanda hubung, dan tanda plus.',
            'birth_date.before' => 'Tanggal lahir harus sebelum hari ini.',
        ];
    }
}
