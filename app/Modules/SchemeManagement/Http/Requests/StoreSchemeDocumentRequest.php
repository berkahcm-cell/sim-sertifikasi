<?php

namespace App\Modules\SchemeManagement\Http\Requests;

use App\Enums\SchemeDocumentType;
use App\Modules\SchemeManagement\Models\Scheme;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSchemeDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Scheme $scheme */
        $scheme = $this->route('scheme');

        return $this->user()?->can('manageDocuments', $scheme) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(SchemeDocumentType::values())],
            'document' => [
                'required',
                'file',
                'max:'.(int) config('sim_serti.scheme_document_max_kb', 5120),
                'mimes:'.config('sim_serti.scheme_document_mimes', 'pdf,jpg,jpeg,png,doc,docx'),
            ],
            'notes' => ['nullable', 'string', 'max:1000'],
            'replace_document_id' => ['nullable', 'integer', 'min:1'],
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
            'notes' => 'catatan dokumen',
            'replace_document_id' => 'dokumen yang diganti',
        ];
    }
}
