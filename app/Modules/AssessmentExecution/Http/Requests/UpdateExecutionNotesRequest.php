<?php

namespace App\Modules\AssessmentExecution\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateExecutionNotesRequest extends FormRequest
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
            'execution_notes' => ['required', 'string', 'max:10000'],
        ];
    }
}
