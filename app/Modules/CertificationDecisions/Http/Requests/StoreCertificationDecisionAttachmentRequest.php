<?php

namespace App\Modules\CertificationDecisions\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCertificationDecisionAttachmentRequest extends FormRequest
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
        $maxKb = (int) config('sim_serti.certification_decision_attachment_max_kb', 5120);
        $mimes = (string) config('sim_serti.certification_decision_attachment_mimes', 'pdf,jpg,jpeg,png,doc,docx');

        return [
            'file' => ['required', 'file', 'max:'.$maxKb, 'mimes:'.$mimes],
            'title' => ['nullable', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'file' => 'berkas lampiran',
            'title' => 'judul lampiran',
            'notes' => 'catatan lampiran',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.mimes' => 'Jenis berkas lampiran tidak diizinkan.',
            'file.max' => 'Ukuran lampiran melebihi batas yang diizinkan.',
        ];
    }
}
