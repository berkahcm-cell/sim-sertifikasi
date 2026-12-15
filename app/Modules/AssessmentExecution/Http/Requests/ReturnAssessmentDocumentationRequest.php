<?php

namespace App\Modules\AssessmentExecution\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReturnAssessmentDocumentationRequest extends FormRequest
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
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'Alasan pengembalian dokumentasi wajib diisi.',
            'reason.min' => 'Alasan pengembalian minimal 10 karakter.',
        ];
    }
}
