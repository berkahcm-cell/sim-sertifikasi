<?php

namespace App\Modules\Registration\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UploadApl02EvidenceRequest extends FormRequest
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
        $mimes = (string) config('sim_serti.apl02_evidence_mimes', 'pdf,jpg,jpeg,png,doc,docx');
        $maxKb = (int) config('sim_serti.apl02_evidence_max_kb', 5120);
        $categories = array_keys((array) config('sim_serti.apl02_evidence_categories', []));

        return [
            'evidence' => ['required', 'file', 'max:'.$maxKb, 'mimes:'.$mimes],
            'description' => ['nullable', 'string', 'max:500'],
            'category' => ['nullable', Rule::in($categories)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'evidence' => 'dokumen bukti',
            'description' => 'keterangan bukti',
            'category' => 'jenis bukti',
        ];
    }
}
