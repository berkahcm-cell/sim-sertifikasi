<?php

namespace App\Modules\TUKManagement\Http\Requests;

use App\Modules\TUKManagement\Models\Tuk;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTukRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Tuk::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'mitra_id' => [
                'required',
                'integer',
                Rule::exists('mitras', 'id')->whereNull('deleted_at'),
                Rule::unique('tuks', 'mitra_id')->whereNull('deleted_at'),
            ],
            'code' => ['nullable', 'string', 'max:50', 'alpha_dash', Rule::unique('tuks', 'code')->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['nullable', Rule::in(array_keys(config('sim_serti.tuk_types', [])))],
            'address' => ['nullable', 'string', 'max:1000'],
            'province' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'village' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'regex:/^[0-9]{0,10}$/'],
            'phone' => ['nullable', 'regex:/^[0-9+\-()\s.]{6,30}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'contact_position' => ['nullable', 'string', 'max:100'],
            'contact_phone' => ['nullable', 'regex:/^[0-9+\-()\s.]{6,30}$/'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'valid_from' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:valid_from'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'mitra_id' => 'mitra induk',
            'code' => 'kode TUK',
            'name' => 'nama TUK',
            'type' => 'jenis TUK',
            'address' => 'alamat',
            'province' => 'provinsi',
            'city' => 'kabupaten/kota',
            'district' => 'kecamatan',
            'village' => 'kelurahan/desa',
            'postal_code' => 'kode pos',
            'phone' => 'telepon',
            'email' => 'email',
            'contact_person' => 'nama penanggung jawab',
            'contact_position' => 'jabatan penanggung jawab',
            'contact_phone' => 'telepon penanggung jawab',
            'contact_email' => 'email penanggung jawab',
            'capacity' => 'kapasitas',
            'valid_from' => 'tanggal mulai berlaku',
            'valid_until' => 'tanggal akhir berlaku',
            'notes' => 'catatan',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => $this->filled('code') ? strtoupper(trim((string) $this->input('code'))) : null,
            'email' => $this->filled('email') ? strtolower(trim((string) $this->input('email'))) : null,
            'contact_email' => $this->filled('contact_email') ? strtolower(trim((string) $this->input('contact_email'))) : null,
        ]);
    }
}
