<?php

namespace App\Modules\UserManagement\Http\Requests;

use App\Modules\UserManagement\Models\Assessor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAssessorSchemeRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Assessor $assessor */
        $assessor = $this->route('assessor');

        return $this->user()?->can('manageSchemes', $assessor) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Assessor $assessor */
        $assessor = $this->route('assessor');
        $pivotId = (int) $this->route('scheme');

        return [
            'scheme_id' => [
                'required',
                'integer',
                Rule::exists('schemes', 'id')->whereNull('deleted_at'),
                Rule::unique('assessor_schemes', 'scheme_id')
                    ->where('assessor_id', $assessor->getKey())
                    ->ignore($pivotId),
            ],
            'assigned_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:assigned_at'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'scheme_id' => 'skema sertifikasi',
            'assigned_at' => 'tanggal pemberian kewenangan',
            'expires_at' => 'tanggal akhir kewenangan',
            'is_active' => 'status kewenangan',
        ];
    }
}
