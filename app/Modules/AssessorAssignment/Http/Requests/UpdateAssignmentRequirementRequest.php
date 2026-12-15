<?php

namespace App\Modules\AssessorAssignment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAssignmentRequirementRequest extends FormRequest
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
            'minimum_assessor_count' => ['required', 'integer', 'min:1', 'max:20'],
            'required_lead_assessor' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'minimum_assessor_count.required' => 'Jumlah asesor minimum wajib diisi.',
            'minimum_assessor_count.min' => 'Jumlah asesor minimum minimal 1.',
        ];
    }
}
