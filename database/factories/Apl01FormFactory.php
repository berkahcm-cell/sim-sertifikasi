<?php

namespace Database\Factories;

use App\Enums\FormStatus;
use App\Modules\Registration\Models\Apl01Form;
use App\Modules\Registration\Models\Registration;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Apl01Form>
 */
class Apl01FormFactory extends Factory
{
    protected $model = Apl01Form::class;

    public function definition(): array
    {
        return [
            'registration_id' => Registration::factory(),
            'status' => FormStatus::Draft,
            'data' => ['source' => 'factory'],
        ];
    }
}
