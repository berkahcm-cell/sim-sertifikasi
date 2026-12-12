<?php

namespace App\Modules\Registration\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveApl01DraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Draft boleh disimpan walau belum lengkap. Nilai yang diisi tetap
     * divalidasi formatnya agar data kotor tidak masuk ke snapshot formulir.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $employmentStatuses = array_keys((array) config('sim_serti.apl01_employment_statuses', []));
        $purposes = array_keys((array) config('sim_serti.apl01_purposes', []));

        return [
            'personal.name' => ['nullable', 'string', 'max:150'],
            'personal.nik' => ['nullable', 'string', 'max:32'],
            'personal.birth_place' => ['nullable', 'string', 'max:100'],
            'personal.birth_date' => ['nullable', 'date', 'before:today'],
            'personal.gender' => ['nullable', Rule::in(['L', 'P'])],
            'personal.address' => ['nullable', 'string', 'max:500'],
            'personal.province' => ['nullable', 'string', 'max:100'],
            'personal.city' => ['nullable', 'string', 'max:100'],
            'personal.district' => ['nullable', 'string', 'max:100'],
            'personal.village' => ['nullable', 'string', 'max:100'],
            'personal.postal_code' => ['nullable', 'string', 'max:10'],
            'personal.phone' => ['nullable', 'string', 'max:30'],
            'personal.email' => ['nullable', 'email', 'max:150'],
            'personal.education_level' => ['nullable', 'string', 'max:50'],
            'personal.education_institution' => ['nullable', 'string', 'max:150'],

            'employment.status' => ['nullable', Rule::in($employmentStatuses)],
            'employment.company_name' => ['nullable', 'string', 'max:150'],
            'employment.position' => ['nullable', 'string', 'max:100'],
            'employment.company_address' => ['nullable', 'string', 'max:500'],
            'employment.company_phone' => ['nullable', 'string', 'max:30'],
            'employment.company_email' => ['nullable', 'email', 'max:150'],
            'employment.business_field' => ['nullable', 'string', 'max:150'],
            'employment.years_worked' => ['nullable', 'integer', 'min:0', 'max:80'],

            'purpose' => ['nullable', Rule::in($purposes)],
            'purpose_other' => ['nullable', 'string', 'max:200', 'required_if:purpose,other'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'personal.name' => 'nama lengkap',
            'personal.nik' => 'NIK',
            'personal.birth_place' => 'tempat lahir',
            'personal.birth_date' => 'tanggal lahir',
            'personal.gender' => 'jenis kelamin',
            'personal.address' => 'alamat',
            'personal.province' => 'provinsi',
            'personal.city' => 'kabupaten/kota',
            'personal.district' => 'kecamatan',
            'personal.village' => 'kelurahan/desa',
            'personal.postal_code' => 'kode pos',
            'personal.phone' => 'nomor telepon',
            'personal.email' => 'email',
            'personal.education_level' => 'pendidikan terakhir',
            'personal.education_institution' => 'nama institusi pendidikan',
            'employment.status' => 'status pekerjaan',
            'employment.company_name' => 'nama perusahaan/instansi',
            'employment.position' => 'jabatan',
            'employment.company_address' => 'alamat perusahaan',
            'employment.company_phone' => 'telepon perusahaan',
            'employment.company_email' => 'email perusahaan',
            'employment.business_field' => 'bidang usaha',
            'employment.years_worked' => 'lama bekerja',
            'purpose' => 'tujuan permohonan',
            'purpose_other' => 'tujuan lainnya',
        ];
    }
}
