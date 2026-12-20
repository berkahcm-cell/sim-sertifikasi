<?php

namespace App\Modules\Certificates\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class IssueCertificateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('template_id') && $this->filled('certificate_template_id')) {
            $this->merge(['template_id' => $this->input('certificate_template_id')]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'registration_id' => ['required', 'integer', 'exists:registrations,id'],
            'template_id' => ['nullable', 'integer', 'exists:certificate_templates,id'],
            'certificate_template_id' => ['nullable', 'integer', 'exists:certificate_templates,id'],
            'valid_from' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:valid_from'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'registration_id' => 'pendaftaran',
            'template_id' => 'template sertifikat',
            'certificate_template_id' => 'template sertifikat',
            'valid_from' => 'mulai berlaku',
            'valid_until' => 'akhir berlaku',
            'reason' => 'catatan penerbitan',
        ];
    }
}
