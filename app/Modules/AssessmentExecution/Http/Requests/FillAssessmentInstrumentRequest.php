<?php

namespace App\Modules\AssessmentExecution\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FillAssessmentInstrumentRequest extends FormRequest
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
            'responses' => ['required', 'array'],
            'responses.*.item_id' => ['nullable', 'integer'],
            'responses.*.response_value' => ['nullable'],
            'responses.*.notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
