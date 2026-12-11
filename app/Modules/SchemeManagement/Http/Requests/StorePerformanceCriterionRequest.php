<?php

namespace App\Modules\SchemeManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePerformanceCriterionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manageCriteria', $this->route('unit')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => ['nullable', 'string', 'max:50'],
            'description' => ['required', 'string', 'max:5000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'code' => 'kode/nomor KUK',
            'description' => 'deskripsi KUK',
            'sort_order' => 'urutan KUK',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => $this->filled('code') ? trim((string) $this->input('code')) : null,
        ]);
    }
}
