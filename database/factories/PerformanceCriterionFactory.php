<?php

namespace Database\Factories;

use App\Modules\SchemeManagement\Models\CompetencyElement;
use App\Modules\SchemeManagement\Models\PerformanceCriterion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PerformanceCriterion>
 */
class PerformanceCriterionFactory extends Factory
{
    protected $model = PerformanceCriterion::class;

    public function definition(): array
    {
        return [
            'competency_element_id' => CompetencyElement::factory(),
            'code' => 'KUK-'.fake()->unique()->numerify('######'),
            'description' => fake()->sentence(8),
            'sort_order' => fake()->numberBetween(1, 10),
        ];
    }
}
