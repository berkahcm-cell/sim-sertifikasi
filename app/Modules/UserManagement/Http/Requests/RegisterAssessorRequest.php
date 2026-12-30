<?php

namespace App\Modules\UserManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterAssessorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('national_id')) {
            $this->merge(['national_id' => preg_replace('/\s+/', '', (string) $this->input('national_id'))]);
        }

        if ($this->has('email')) {
            $this->merge(['email' => strtolower(trim((string) $this->input('email')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:100'],
            'national_id' => ['required', 'string', 'regex:/^\d{8,32}$/'],
            'competency_field' => ['nullable', 'string', 'max:200'],
            'certificate_number' => ['nullable', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s().]{8,30}$/'],
            'address' => ['required', 'string', 'max:1000'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'terms' => ['required', 'accepted'],
            'website' => ['nullable', 'prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama lengkap',
            'title' => 'gelar',
            'national_id' => 'NIK',
            'competency_field' => 'bidang kompetensi',
            'certificate_number' => 'nomor sertifikat asesor',
            'email' => 'email',
            'phone' => 'nomor HP',
            'address' => 'alamat',
            'password' => 'password',
            'terms' => 'persetujuan syarat dan kebijakan privasi',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'national_id.regex' => 'NIK harus terdiri dari 8 sampai 32 digit angka.',
            'website.prohibited' => 'Permintaan ditolak karena terdeteksi sebagai aktivitas otomatis.',
        ];
    }
}
