<?php

namespace App\Modules\TUKManagement\Http\Requests;

use App\Enums\TukFacilityStatus;
use App\Modules\TUKManagement\Models\Tuk;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTukFacilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Tuk $tuk */
        $tuk = $this->route('tuk');

        return $this->user()?->can('manageFacilities', $tuk) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', Rule::in(array_keys(config('sim_serti.tuk_facility_categories', [])))],
            'description' => ['nullable', 'string', 'max:1000'],
            'quantity' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'condition' => ['required', Rule::in(TukFacilityStatus::values())],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama fasilitas',
            'category' => 'kategori fasilitas',
            'description' => 'deskripsi',
            'quantity' => 'jumlah',
            'condition' => 'kondisi',
            'notes' => 'catatan',
        ];
    }
}
