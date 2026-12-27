<?php

namespace App\Modules\Applicants\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PreviewApplicantImportRequest extends FormRequest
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
            'file' => [
                'required',
                'file',
                'max:'.(int) config('sim_serti.applicant_import_max_kb', 5120),
            ],
            'mode' => ['nullable', Rule::in(['add_only', 'update_limited'])],
            'create_account' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'file' => 'berkas impor',
            'mode' => 'mode impor',
        ];
    }
}
