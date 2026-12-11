<?php

namespace App\Modules\SchemeManagement\Http\Requests;

use App\Enums\CompetencyUnitStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCompetencyUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('unit')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $unit = $this->route('unit');

        return [
            'scheme_id' => [
                'required',
                'integer',
                Rule::exists('schemes', 'id')->whereNull('deleted_at'),
            ],
            'code' => [
                'required',
                'string',
                'max:50',
                'regex:/^[A-Z0-9._-]+$/',
                Rule::unique('competency_units', 'code')->ignore($unit?->getKey()),
            ],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'standard_reference' => ['nullable', 'string', 'max:255'],
            'standard_version' => ['nullable', 'string', 'max:50'],
            'assessment_reference' => ['nullable', 'string', 'max:5000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'status' => ['nullable', Rule::in(CompetencyUnitStatus::values())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'scheme_id' => 'skema sertifikasi',
            'code' => 'kode unit',
            'title' => 'judul unit',
            'description' => 'deskripsi unit',
            'standard_reference' => 'standar kompetensi',
            'standard_version' => 'versi standar',
            'assessment_reference' => 'referensi asesmen',
            'sort_order' => 'urutan unit',
            'status' => 'status unit',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.regex' => 'Kode unit hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => $this->filled('code') ? strtoupper(trim((string) $this->input('code'))) : null,
        ]);
    }
}
