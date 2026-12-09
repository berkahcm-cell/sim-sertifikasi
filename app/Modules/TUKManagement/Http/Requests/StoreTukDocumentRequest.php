<?php

namespace App\Modules\TUKManagement\Http\Requests;

use App\Enums\TukDocumentType;
use App\Modules\TUKManagement\Models\Tuk;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTukDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Tuk $tuk */
        $tuk = $this->route('tuk');

        return $this->user()?->can('manageDocuments', $tuk) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(TukDocumentType::values())],
            'document' => [
                'required',
                'file',
                'max:'.(int) config('sim_serti.tuk_document_max_kb', 5120),
                'mimes:'.config('sim_serti.tuk_document_mimes', 'pdf,jpg,jpeg,png,doc,docx'),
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
