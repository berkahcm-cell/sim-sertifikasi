<?php

namespace App\Modules\UserManagement\Http\Requests;

use App\Modules\UserManagement\Models\Assessor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ConfirmAssessorImportRequest extends FormRequest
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
        ];
    }
}
