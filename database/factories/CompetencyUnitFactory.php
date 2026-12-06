<?php

namespace Database\Factories;

use App\Modules\SchemeManagement\Models\CompetencyUnit;
use App\Modules\SchemeManagement\Models\Scheme;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CompetencyUnit>
 */
class CompetencyUnitFactory extends Factory
{
    protected $model = CompetencyUnit::class;

    public function definition(): array
    {
        return [
            'scheme_id' => Scheme::factory(),
            'code' => 'UNIT-'.fake()->unique()->numerify('######'),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'sort_order' => fake()->numberBetween(1, 10),
            'is_active' => true,
        ];
    }
}
