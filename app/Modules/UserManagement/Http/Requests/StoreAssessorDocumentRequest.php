<?php

namespace App\Modules\UserManagement\Http\Requests;

use App\Enums\AssessorDocumentType;
use App\Modules\UserManagement\Models\Assessor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAssessorDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Assessor $assessor */
        $assessor = $this->route('assessor');

        return $this->user()?->can('manageDocuments', $assessor) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(AssessorDocumentType::values())],
            'document' => [
                'required',
                'file',
                'max:'.(int) config('sim_serti.assessor_document_max_kb', 5120),
                'mimes:'.config('sim_serti.assessor_document_mimes', 'pdf,jpg,jpeg,png,doc,docx'),
            ],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'type' => 'jenis dokumen',
            'document' => 'dokumen',
            'notes' => 'catatan',
        ];
    }
}
