<?php

namespace App\Modules\Registration\Http\Requests;

use App\Modules\Registration\Models\Apl01Requirement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateApl01RequirementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Apl01Requirement $requirement */
        $requirement = $this->route('requirement');
        $schemeId = (int) $this->input('scheme_id', $requirement->scheme_id);

        return [
            'scheme_id' => ['required', 'integer', 'exists:schemes,id'],
            'code' => [
                'required', 'string', 'max:50', 'regex:/^[a-z0-9_\-]+$/',
                Rule::unique('apl01_requirements', 'code')
                    ->where('scheme_id', $schemeId)
                    ->ignore($requirement->getKey()),
            ],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_required' => ['boolean'],
            'allowed_file_types' => ['required', 'string', 'max:100'],
            'max_file_size' => ['required', 'integer', 'min:1', 'max:51200'],
            'is_active' => ['boolean'],
            'sequence_number' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'scheme_id' => 'skema sertifikasi',
            'code' => 'kode persyaratan',
            'name' => 'nama persyaratan',
            'description' => 'deskripsi',
            'is_required' => 'wajib',
            'allowed_file_types' => 'jenis file yang diizinkan',
            'max_file_size' => 'ukuran maksimum file',
            'is_active' => 'status aktif',
            'sequence_number' => 'urutan',
        ];
    }
}
