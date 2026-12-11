<?php

namespace App\Modules\SchemeManagement\Http\Requests;

use App\Modules\SchemeManagement\Models\Scheme;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSchemeVersionRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Scheme $scheme */
        $scheme = $this->route('scheme');

        return $this->user()?->can('manageVersions', $scheme) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Scheme $scheme */
        $scheme = $this->route('scheme');

        return [
            'version' => [
                'required',
                'string',
                'max:20',
                'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('scheme_versions', 'version')
                    ->where(fn ($query) => $query->where('scheme_id', $scheme->getKey())),
            ],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['nullable', Rule::in(array_keys(config('sim_serti.scheme_types', [])))],
            'description' => ['nullable', 'string', 'max:5000'],
            'requirements' => ['nullable', 'string', 'max:5000'],
            'document_number' => ['nullable', 'string', 'max:100'],
            'effective_from' => ['nullable', 'date'],
            'effective_until' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'review_date' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'version' => 'versi skema',
            'name' => 'nama skema',
            'type' => 'jenis skema',
            'description' => 'deskripsi',
            'requirements' => 'persyaratan',
            'document_number' => 'nomor dokumen/penetapan',
            'effective_from' => 'tanggal mulai berlaku',
            'effective_until' => 'tanggal akhir berlaku',
            'review_date' => 'tanggal peninjauan',
            'reason' => 'alasan perubahan versi',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'version' => $this->filled('version') ? trim((string) $this->input('version')) : null,
            'reason' => $this->filled('reason') ? trim((string) $this->input('reason')) : null,
        ]);
    }
}
