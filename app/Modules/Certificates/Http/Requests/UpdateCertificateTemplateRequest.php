<?php

namespace App\Modules\Certificates\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCertificateTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('code')) {
            $this->merge(['code' => strtoupper(trim((string) $this->input('code')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $templateId = $this->route('template')?->getKey();

        return [
            'code' => ['sometimes', 'required', 'string', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('certificate_templates', 'code')->ignore($templateId)],
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'label' => ['sometimes', 'required', 'string', 'max:100'],
            'paper_size' => ['sometimes', 'required', Rule::in(['A4', 'Letter', 'Legal'])],
            'orientation' => ['sometimes', 'required', Rule::in(['portrait', 'landscape'])],
            'layout' => ['sometimes', 'nullable'],
            'background_path' => ['sometimes', 'nullable', 'string', 'max:255'],
            'background' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'version' => ['nullable', 'string', 'max:20', 'regex:/^\d+\.\d+(?:\.\d+)?$/'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'code' => 'kode template',
            'name' => 'nama template',
            'description' => 'deskripsi',
            'label' => 'label dokumen',
            'paper_size' => 'ukuran kertas',
            'orientation' => 'orientasi',
            'layout' => 'tata letak',
            'background' => 'latar template',
        ];
    }
}
