<?php

namespace App\Modules\UserManagement\Http\Requests;

use App\Modules\UserManagement\Models\Assessor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PreviewAssessorImportRequest extends FormRequest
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
            'file' => [
                'required',
                'file',
                'max:'.(int) config('sim_serti.assessor_import_max_kb', 5120),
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
            'file' => 'berkas impor asesor',
            'mode' => 'mode impor',
        ];
    }
}
