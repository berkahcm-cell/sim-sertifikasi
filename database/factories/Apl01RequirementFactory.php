<?php

namespace Database\Factories;

use App\Modules\Registration\Models\Apl01Requirement;
use App\Modules\SchemeManagement\Models\Scheme;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Apl01Requirement>
 */
class Apl01RequirementFactory extends Factory
{
    protected $model = Apl01Requirement::class;

    public function definition(): array
    {
        return [
            'scheme_id' => Scheme::factory(),
            'code' => 'req_'.fake()->unique()->numerify('#####'),
            'name' => 'Persyaratan '.fake()->word(),
            'description' => fake()->sentence(),
            'is_required' => true,
            'allowed_file_types' => 'pdf,jpg,jpeg,png',
            'max_file_size' => 5120,
            'is_active' => true,
            'sequence_number' => fake()->numberBetween(0, 20),
        ];
    }

    public function optional(): static
    {
        return $this->state(fn (): array => [
            'is_required' => false,
        ]);
    }
}
