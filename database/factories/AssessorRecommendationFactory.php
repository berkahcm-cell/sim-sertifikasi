<?php

namespace Database\Factories;

use App\Enums\RecommendationStatus;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\AssessorRecommendation;
use App\Modules\UserManagement\Models\Assessor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssessorRecommendation>
 */
class AssessorRecommendationFactory extends Factory
{
    protected $model = AssessorRecommendation::class;

    public function definition(): array
    {
        return [
            'assessment_id' => Assessment::factory(),
            'assessor_id' => Assessor::factory(),
            'recommendation' => RecommendationStatus::Pending,
            'summary' => fake()->sentence(),
        ];
    }

    public function competent(): static
    {
        return $this->state(fn (): array => [
            'recommendation' => RecommendationStatus::Competent,
            'submitted_at' => now(),
            'locked_at' => now(),
        ]);
    }
}
