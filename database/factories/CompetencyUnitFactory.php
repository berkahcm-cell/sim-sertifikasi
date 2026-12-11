<?php

namespace Database\Factories;

use App\Enums\CompetencyUnitStatus;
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
            'standard_reference' => 'SKKNI '.fake()->numerify('###'),
            'standard_version' => '2018',
            'assessment_reference' => null,
            'sort_order' => fake()->numberBetween(1, 10),
            'status' => CompetencyUnitStatus::Active,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'status' => CompetencyUnitStatus::Inactive,
            'is_active' => false,
        ]);
    }
}
