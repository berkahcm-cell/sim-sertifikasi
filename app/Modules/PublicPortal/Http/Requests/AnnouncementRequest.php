<?php

namespace App\Modules\PublicPortal\Http\Requests;

use App\Modules\PublicPortal\Enums\PublicationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AnnouncementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'status' => $this->input('status', PublicationStatus::Draft->value),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:180', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'excerpt' => ['nullable', 'string', 'max:2000'],
            'body' => ['required', 'string', 'max:200000'],
            'is_featured' => ['nullable', 'boolean'],
            'expires_at' => ['nullable', 'date'],
            'status' => ['required', Rule::in(PublicationStatus::values())],
            'published_at' => ['nullable', 'date'],
        ];
    }
}
