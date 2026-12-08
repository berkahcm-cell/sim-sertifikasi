<?php

namespace App\Modules\PartnerManagement\Http\Requests;

use App\Modules\PartnerManagement\Models\Mitra;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMitraRequest extends FormRequest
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
        /** @var Mitra $mitra */
        $mitra = $this->route('mitra');

        return [
            'code' => ['nullable', 'string', 'max:50', 'alpha_dash', Rule::unique('mitras', 'code')->ignore($mitra->getKey())],
            'name' => ['required', 'string', 'max:255'],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'institution_type' => ['nullable', Rule::in(array_keys(config('sim_serti.mitra_institution_types', [])))],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'regex:/^[0-9+\-()\s.]{6,30}$/'],
            'website' => ['nullable', 'url', 'max:150'],
            'address' => ['nullable', 'string', 'max:1000'],
            'province' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'village' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'regex:/^[0-9]{0,10}$/'],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'contact_position' => ['nullable', 'string', 'max:100'],
            'contact_phone' => ['nullable', 'regex:/^[0-9+\-()\s.]{6,30}$/'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'leader_name' => ['nullable', 'string', 'max:150'],
            'leader_position' => ['nullable', 'string', 'max:100'],
            'legal_number' => ['nullable', 'string', 'max:100'],
            'legal_date' => ['nullable', 'date'],
            'cooperation_started_at' => ['nullable', 'date'],
            'cooperation_ended_at' => ['nullable', 'date', 'after_or_equal:cooperation_started_at'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'code' => 'kode mitra',
            'name' => 'nama mitra',
            'legal_name' => 'nama legal',
            'institution_type' => 'jenis lembaga',
            'email' => 'email',
            'phone' => 'telepon',
            'website' => 'website',
            'address' => 'alamat',
            'province' => 'provinsi',
            'city' => 'kabupaten/kota',
            'district' => 'kecamatan',
            'village' => 'kelurahan/desa',
            'postal_code' => 'kode pos',
            'contact_person' => 'nama PIC',
            'contact_position' => 'jabatan PIC',
            'contact_phone' => 'telepon PIC',
            'contact_email' => 'email PIC',
            'leader_name' => 'nama pimpinan',
            'leader_position' => 'jabatan pimpinan',
            'legal_number' => 'nomor legalitas',
            'legal_date' => 'tanggal legalitas',
            'cooperation_started_at' => 'tanggal mulai kerja sama',
            'cooperation_ended_at' => 'tanggal akhir kerja sama',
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
