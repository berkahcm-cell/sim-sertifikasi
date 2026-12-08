<?php

namespace App\Modules\PartnerManagement\Http\Requests;

use App\Modules\PartnerManagement\Models\Mitra;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMitraTukRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Mitra $mitra */
        $mitra = $this->route('mitra');

        return $this->user()?->can('update', $mitra) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('tuks', 'code')],
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'regex:/^[0-9]{0,10}$/'],
            'phone' => ['nullable', 'regex:/^[0-9+\-()\s.]{6,30}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:10000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'code' => 'kode TUK',
            'name' => 'nama TUK',
            'address' => 'alamat',
            'city' => 'kabupaten/kota',
            'province' => 'provinsi',
            'postal_code' => 'kode pos',
            'phone' => 'telepon',
            'email' => 'email',
            'contact_person' => 'penanggung jawab',
            'capacity' => 'kapasitas',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => $this->filled('code') ? strtoupper(trim((string) $this->input('code'))) : null,
            'email' => $this->filled('email') ? strtolower(trim((string) $this->input('email'))) : null,
        ]);
    }
}
