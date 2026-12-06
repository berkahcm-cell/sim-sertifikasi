<?php

namespace Database\Factories;

use App\Modules\SchemeManagement\Models\CompetencyElement;
use App\Modules\SchemeManagement\Models\CompetencyUnit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CompetencyElement>
 */
class CompetencyElementFactory extends Factory
{
    protected $model = CompetencyElement::class;

    public function definition(): array
    {
        return [
            'competency_unit_id' => CompetencyUnit::factory(),
            'code' => 'ELEM-'.fake()->unique()->numerify('######'),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'sort_order' => fake()->numberBetween(1, 10),
        ];
    }
}
