<?php

namespace App\Modules\AssessorAssignment\Http\Requests;

use App\Enums\AssessorAssignmentRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAssessorAssignmentRequest extends FormRequest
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
        return [
            'assessor_id' => ['required', 'integer', 'exists:assessors,id'],
            'role' => ['required', Rule::in([
                AssessorAssignmentRole::LeadAssessor->value,
                AssessorAssignmentRole::MemberAssessor->value,
                AssessorAssignmentRole::Observer->value,
            ])],
            'notes' => ['nullable', 'string', 'max:2000'],
            'acknowledge_review' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'assessor_id.required' => 'Asesor wajib dipilih.',
            'assessor_id.exists' => 'Asesor yang dipilih tidak ditemukan.',
            'role.required' => 'Peran asesor wajib dipilih.',
            'role.in' => 'Peran asesor tidak valid.',
        ];
    }
}
