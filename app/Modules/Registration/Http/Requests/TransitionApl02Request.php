<?php

namespace App\Modules\Registration\Http\Requests;

use App\Enums\Apl02Status;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransitionApl02Request extends FormRequest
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
                Apl02Status::UnderReview->value,
                Apl02Status::Revision->value,
                Apl02Status::Accepted->value,
                Apl02Status::Rejected->value,
            ])],
            'notes' => [
                'nullable',
                'string',
                'max:2000',
                'required_if:status,'.Apl02Status::Revision->value.','.Apl02Status::Rejected->value,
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

    public function targetStatus(): Apl02Status
    {
        return Apl02Status::from($this->validated('status'));
    }
}
