<?php

namespace App\Modules\Applicants\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmApplicantImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('applicants.import') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'batch_token' => ['required', 'string', 'max:80', 'exists:applicant_import_batches,token'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'batch_token' => 'token batch impor',
        ];
    }
}
