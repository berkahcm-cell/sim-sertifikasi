<?php

namespace App\Modules\UserManagement\Http\Requests;

use App\Modules\UserManagement\Models\Assessor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ApplyAssessorImportMappingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('import', Assessor::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'batch_token' => ['required', 'string', 'max:80', 'exists:applicant_import_batches,token'],
            'mapping' => ['required', 'array'],
            'mapping.*' => ['nullable', 'integer', 'min:0'],
            'mode' => ['nullable', Rule::in(['add_only', 'update_limited'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'batch_token' => 'token batch impor',
            'mapping' => 'pemetaan kolom',
        ];
    }
}
