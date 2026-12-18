<?php

namespace App\Modules\Applicants\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitIdentityChangeRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:150'],
            'nik' => ['required', 'digits:16', Rule::unique('applicants', 'nik')->ignore($applicantId)],
            'birth_place' => ['required', 'string', 'max:100'],
            'birth_date' => ['required', 'date', 'before:today'],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'citizenship' => ['required', Rule::in(array_keys((array) config('sim_serti.applicant_citizenships', ['WNI' => 'WNI'])))],
            'religion' => ['nullable', Rule::in(array_keys((array) config('sim_serti.applicant_religions', [])))],
            'marital_status' => ['nullable', Rule::in(array_keys((array) config('sim_serti.applicant_marital_statuses', [])))],
            'reason' => ['required', 'string', 'max:1000'],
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
            'citizenship' => 'kewarganegaraan',
            'religion' => 'agama',
            'marital_status' => 'status pernikahan',
            'reason' => 'alasan perubahan',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nik.digits' => 'NIK harus terdiri dari 16 digit angka.',
            'birth_date.before' => 'Tanggal lahir harus sebelum hari ini.',
        ];
    }
}
