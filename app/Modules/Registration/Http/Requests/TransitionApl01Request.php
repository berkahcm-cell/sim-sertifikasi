<?php

namespace App\Modules\Registration\Http\Requests;

use App\Enums\FormStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransitionApl01Request extends FormRequest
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
        return [
            'status' => ['required', Rule::in([
                FormStatus::UnderReview->value,
                FormStatus::Revision->value,
                FormStatus::Verified->value,
                FormStatus::Rejected->value,
            ])],
            'notes' => [
                'nullable',
                'string',
                'max:2000',
                'required_if:status,'.FormStatus::Revision->value.','.FormStatus::Rejected->value,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status' => 'status formulir',
            'notes' => 'catatan pemeriksaan',
        ];
    }

    public function targetStatus(): FormStatus
    {
        return FormStatus::from($this->validated('status'));
    }
}
