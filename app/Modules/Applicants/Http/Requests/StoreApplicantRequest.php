<?php

namespace App\Modules\Applicants\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreApplicantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('applicants.create') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $mode = (string) $this->input('account_mode', 'without_account');

        return [
            'account_mode' => ['required', Rule::in(['without_account', 'with_account', 'link_account'])],
            'user_id' => [
                Rule::requiredIf($mode === 'link_account'),
                'nullable',
                'integer',
                'exists:users,id',
                Rule::unique('applicants', 'user_id'),
            ],
            'username' => [
                Rule::requiredIf($mode === 'with_account'),
                'nullable',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('users', 'username'),
            ],
            'password' => [
                Rule::requiredIf($mode === 'with_account'),
                'nullable',
                'confirmed',
                Password::min(12)->mixedCase()->numbers(),
            ],
            'name' => ['required', 'string', 'max:150'],
            'nik' => ['required', 'digits:16', Rule::unique('applicants', 'nik')],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('applicants', 'email'),
                Rule::when($mode === 'with_account', [Rule::unique('users', 'email')]),
            ],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{8,30}$/'],
            'whatsapp' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{8,30}$/'],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'birth_place' => ['required', 'string', 'max:100'],
            'birth_date' => ['required', 'date', 'before:today'],
            'citizenship' => ['required', Rule::in(array_keys((array) config('sim_serti.applicant_citizenships', ['WNI' => 'WNI'])))],
            'religion' => ['nullable', Rule::in(array_keys((array) config('sim_serti.applicant_religions', [])))],
            'marital_status' => ['nullable', Rule::in(array_keys((array) config('sim_serti.applicant_marital_statuses', [])))],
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
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'account_mode' => 'mode akun',
            'user_id' => 'akun yang ditautkan',
            'username' => 'username',
            'password' => 'password',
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
            'user_id.unique' => 'Akun yang dipilih sudah tertaut dengan data Asesi lain.',
        ];
    }
}
