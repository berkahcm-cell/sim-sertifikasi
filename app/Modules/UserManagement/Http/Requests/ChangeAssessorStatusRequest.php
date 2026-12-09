<?php

namespace App\Modules\UserManagement\Http\Requests;

use App\Enums\AssessorStatus;
use App\Modules\UserManagement\Models\Assessor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeAssessorStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Assessor $assessor */
        $assessor = $this->route('assessor');

        return $this->user()?->can('changeStatus', $assessor) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(AssessorStatus::values())],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status' => 'status asesor',
            'reason' => 'alasan perubahan status',
        ];
    }
}
