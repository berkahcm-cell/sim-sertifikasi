<?php

namespace Database\Factories;

use App\Enums\EntityStatus;
use App\Modules\SchemeManagement\Models\Scheme;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Scheme>
 */
class SchemeFactory extends Factory
{
    protected $model = Scheme::class;

    public function definition(): array
    {
        return [
            'code' => 'SKM-'.fake()->unique()->numerify('######'),
            'name' => 'Skema '.fake()->jobTitle(),
            'type' => 'okupasi',
            'description' => fake()->paragraph(),
            'requirements' => fake()->sentence(),
            'version' => '1.0',
            'status' => EntityStatus::Active,
            'effective_from' => now()->subMonths(6)->toDateString(),
            'is_active' => true,
        ];
    }
}
