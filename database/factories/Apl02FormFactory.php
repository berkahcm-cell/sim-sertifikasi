<?php

namespace Database\Factories;

use App\Enums\FormStatus;
use App\Modules\Registration\Models\Apl02Form;
use App\Modules\Registration\Models\Registration;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Apl02Form>
 */
class Apl02FormFactory extends Factory
{
    protected $model = Apl02Form::class;

    public function definition(): array
    {
        return [
            'registration_id' => Registration::factory(),
            'status' => FormStatus::Draft,
            'data' => ['source' => 'factory'],
        ];
    }
}
