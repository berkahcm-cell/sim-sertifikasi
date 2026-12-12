<?php

namespace App\Modules\ApplicantManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateApplicantProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $applicantId = $this->user()?->applicant?->getKey();

        return [
            'name' => ['required', 'string', 'max:150'],
            'nik' => ['required', 'digits:16', Rule::unique('applicants', 'nik')->ignore($applicantId)],
            'birth_place' => ['required', 'string', 'max:100'],
            'birth_date' => ['required', 'date', 'before:today'],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'address' => ['required', 'string', 'max:500'],
            'province' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:100'],
            'village' => ['required', 'string', 'max:100'],
            'postal_code' => ['nullable', 'digits:5'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{8,30}$/'],
            'email' => ['required', 'email', 'max:150', Rule::unique('applicants', 'email')->ignore($applicantId)],
            'education_level' => ['required', Rule::in(array_keys(config('sim_serti.applicant_education_levels', [])))],
            'occupation' => ['nullable', 'string', 'max:100'],
            'institution_name' => ['nullable', 'string', 'max:150'],
            'position' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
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
            'birth_place' => 'tempat lahir',
            'birth_date' => 'tanggal lahir',
            'gender' => 'jenis kelamin',
            'address' => 'alamat',
            'province' => 'provinsi',
            'city' => 'kabupaten/kota',
            'district' => 'kecamatan',
            'village' => 'kelurahan/desa',
            'postal_code' => 'kode pos',
            'phone' => 'nomor telepon/WhatsApp',
            'email' => 'email',
            'education_level' => 'pendidikan terakhir',
            'occupation' => 'pekerjaan',
            'institution_name' => 'instansi/perusahaan',
            'position' => 'jabatan',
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
