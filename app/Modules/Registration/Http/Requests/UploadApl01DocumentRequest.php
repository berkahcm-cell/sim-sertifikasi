<?php

namespace App\Modules\Registration\Http\Requests;

use App\Modules\Registration\Models\Apl01Requirement;
use Illuminate\Foundation\Http\FormRequest;

class UploadApl01DocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Batas ukuran dan jenis file mengikuti konfigurasi persyaratan skema.
     * Jika persyaratan belum dipilih, gunakan batas default aplikasi.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $requirement = Apl01Requirement::query()->find($this->input('requirement_id'));

        $mimes = $requirement?->mimesList() ?? (string) config('sim_serti.apl01_document_mimes', 'pdf,jpg,jpeg,png');
        $maxKb = $requirement?->maxFileSizeKb() ?? (int) config('sim_serti.apl01_document_max_kb', 5120);

        return [
            'requirement_id' => ['required', 'integer', 'exists:apl01_requirements,id'],
            'document' => ['required', 'file', 'max:'.$maxKb, 'mimes:'.$mimes],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'requirement_id' => 'jenis persyaratan',
            'document' => 'dokumen',
        ];
    }
}
