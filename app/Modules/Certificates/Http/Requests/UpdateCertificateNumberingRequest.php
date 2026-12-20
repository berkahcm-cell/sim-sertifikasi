<?php

namespace App\Modules\Certificates\Http\Requests;

use App\Enums\CertificateNumberResetPolicy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCertificateNumberingRequest extends FormRequest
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
        return [
            'organization_code' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/'],
            'number_format' => ['required', 'string', 'max:150'],
            'number_sequence_length' => ['required', 'integer', 'min:3', 'max:12'],
            'number_reset_policy' => ['required', Rule::in(CertificateNumberResetPolicy::values())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'organization_code' => 'kode organisasi',
            'number_format' => 'format nomor sertifikat',
            'number_sequence_length' => 'panjang urutan angka',
            'number_reset_policy' => 'kebijakan reset penomoran',
        ];
    }
}
