<?php

namespace App\Modules\SchemeManagement\Http\Requests;

use App\Modules\SchemeManagement\Models\CompetencyUnit;
use Illuminate\Foundation\Http\FormRequest;

class PreviewCompetencyImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('import', CompetencyUnit::class) ?? false;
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
                'mimes:csv,txt',
                'max:'.(int) config('sim_serti.competency_import_max_kb', 5120),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'file' => 'berkas import',
        ];
    }
}
