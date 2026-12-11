<?php

namespace App\Modules\SchemeManagement\Http\Requests;

use App\Modules\SchemeManagement\Models\Scheme;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSchemeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Scheme::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('schemes', 'code')],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['nullable', Rule::in(array_keys(config('sim_serti.scheme_types', [])))],
            'description' => ['nullable', 'string', 'max:5000'],
            'requirements' => ['nullable', 'string', 'max:5000'],
            'document_number' => ['nullable', 'string', 'max:100'],
            'version' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9._-]+$/'],
            'effective_from' => ['nullable', 'date'],
            'effective_until' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'review_date' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'code' => 'kode skema',
            'name' => 'nama skema',
            'type' => 'jenis skema',
            'description' => 'deskripsi',
            'requirements' => 'persyaratan',
            'document_number' => 'nomor dokumen/penetapan',
            'version' => 'versi skema',
            'effective_from' => 'tanggal mulai berlaku',
            'effective_until' => 'tanggal akhir berlaku',
            'review_date' => 'tanggal peninjauan',
            'notes' => 'catatan internal',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => $this->filled('code') ? strtoupper(trim((string) $this->input('code'))) : null,
            'version' => $this->filled('version') ? trim((string) $this->input('version')) : null,
        ]);
    }
}
