<?php

namespace App\Modules\Applicants\Http\Requests;

use App\Modules\ApplicantManagement\Models\Applicant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreApplicantDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $applicant = $this->route('applicant');

        if ($applicant instanceof Applicant) {
            return $this->user()?->can('manageDocumentsAsAdmin', $applicant) ?? false;
        }

        // Portal Asesi: record selalu ditentukan dari akun yang login, bukan URL.
        return $this->user()?->can('applicants.manage_documents') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $types = array_keys((array) config('sim_serti.applicant_document_types', []));
        $extensions = array_filter(array_map('trim', explode(',', (string) config('sim_serti.applicant_document_mimes', 'pdf,jpg,jpeg,png,doc,docx'))));
        $maxKb = $this->input('type') === 'pas_foto'
            ? (int) config('sim_serti.applicant_photo_max_kb', 2048)
            : (int) config('sim_serti.applicant_document_max_kb', 5120);

        return [
            'type' => ['required', Rule::in($types)],
            'file' => ['required', 'file', 'max:'.$maxKb, 'mimes:'.implode(',', $extensions)],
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
            'file' => 'berkas',
            'notes' => 'catatan',
        ];
    }
}
