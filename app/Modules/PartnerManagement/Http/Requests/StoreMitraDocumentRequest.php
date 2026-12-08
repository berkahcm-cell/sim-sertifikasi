<?php

namespace App\Modules\PartnerManagement\Http\Requests;

use App\Enums\MitraDocumentType;
use App\Modules\PartnerManagement\Models\Mitra;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMitraDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Mitra $mitra */
        $mitra = $this->route('mitra');

        return $this->user()?->can('manageDocuments', $mitra) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(MitraDocumentType::values())],
            'document' => [
                'required',
                'file',
                'max:'.(int) config('sim_serti.mitra_document_max_kb', 5120),
                'mimes:'.config('sim_serti.mitra_document_mimes', 'pdf,jpg,jpeg,png,doc,docx'),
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
