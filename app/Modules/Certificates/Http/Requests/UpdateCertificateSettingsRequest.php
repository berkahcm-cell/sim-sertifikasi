<?php

namespace App\Modules\Certificates\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCertificateSettingsRequest extends FormRequest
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
            'organization_name' => ['required', 'string', 'max:150'],
            'organization_address' => ['nullable', 'string', 'max:500'],
            'organization_contact' => ['nullable', 'string', 'max:150'],
            'organization_website' => ['nullable', 'string', 'max:255'],
            'default_validity_years' => ['required', 'integer', 'min:1', 'max:50'],
            'verification_notice' => ['nullable', 'string', 'max:1000'],
            'default_template_id' => ['nullable', 'integer', 'exists:certificate_templates,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'organization_name' => 'nama organisasi',
            'organization_address' => 'alamat organisasi',
            'organization_contact' => 'kontak organisasi',
            'organization_website' => 'situs organisasi',
            'default_validity_years' => 'masa berlaku default',
            'verification_notice' => 'pemberitahuan verifikasi',
            'default_template_id' => 'template default',
        ];
    }
}
