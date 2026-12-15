<?php

namespace App\Modules\AssessorAssignment\Http\Requests;

use App\Enums\AssessorAssignmentRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReplaceAssessorAssignmentRequest extends FormRequest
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
            'role' => ['required', Rule::in(array_keys(AssessorAssignmentRole::options()))],
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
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
            'assessor_id.required' => 'Asesor pengganti wajib dipilih.',
            'role.required' => 'Peran asesor wajib dipilih.',
            'reason.required' => 'Alasan penggantian wajib diisi.',
            'reason.min' => 'Alasan penggantian minimal 5 karakter.',
        ];
    }
}
