<?php

namespace App\Modules\SchemeManagement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCompetencyElementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manageElements', $this->route('unit')) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => ['nullable', 'string', 'max:50'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'code' => 'kode/nomor elemen',
            'title' => 'judul elemen',
            'description' => 'deskripsi elemen',
            'sort_order' => 'urutan elemen',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => $this->filled('code') ? trim((string) $this->input('code')) : null,
        ]);
    }
}
