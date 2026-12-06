<?php

namespace Database\Factories;

use App\Enums\DecisionStatus;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\Registration\Models\Registration;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CertificationDecision>
 */
class CertificationDecisionFactory extends Factory
{
    protected $model = CertificationDecision::class;

    public function definition(): array
    {
        return [
            'registration_id' => Registration::factory(),
            'assessment_id' => null,
            'decision_number' => null,
            'status' => DecisionStatus::Pending,
            'decided_by_name' => null,
            'decided_at' => null,
            'notes' => fake()->sentence(),
        ];
    }

    public function competent(): static
    {
        return $this->state(fn (): array => [
            'decision_number' => 'KEP-'.now()->format('Ymd').'-'.fake()->unique()->numerify('######'),
            'status' => DecisionStatus::Competent,
            'decided_by_name' => fake()->name(),
            'decided_at' => now(),
            'effective_date' => now()->toDateString(),
            'expiry_date' => now()->addYears(3)->toDateString(),
        ]);
    }

    public function notYetCompetent(): static
    {
        return $this->state(fn (): array => [
            'status' => DecisionStatus::NotYetCompetent,
            'decided_by_name' => fake()->name(),
            'decided_at' => now(),
        ]);
    }
}
