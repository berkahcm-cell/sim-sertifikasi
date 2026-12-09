<?php

namespace App\Modules\UserManagement\Http\Requests;

use App\Modules\UserManagement\Models\Assessor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAssessorQualificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Assessor $assessor */
        $assessor = $this->route('assessor');

        return $this->user()?->can('manageQualifications', $assessor) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Assessor $assessor */
        $assessor = $this->route('assessor');
        $qualificationId = (int) $this->route('qualification');

        return [
            'type' => ['required', Rule::in(array_keys(config('sim_serti.assessor_qualification_types', [])))],
            'name' => ['required', 'string', 'max:200'],
            'document_number' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('assessor_qualifications', 'document_number')
                    ->where('assessor_id', $assessor->getKey())
                    ->ignore($qualificationId),
            ],
            'issuer' => ['nullable', 'string', 'max:150'],
            'issued_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:issued_at'],
            'is_active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'type' => 'jenis kualifikasi',
            'name' => 'nama kualifikasi',
            'document_number' => 'nomor dokumen',
            'issuer' => 'penerbit',
            'issued_at' => 'tanggal terbit',
            'expires_at' => 'tanggal kedaluwarsa',
            'is_active' => 'status aktif',
            'notes' => 'catatan',
        ];
    }
}
