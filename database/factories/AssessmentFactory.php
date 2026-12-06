<?php

namespace Database\Factories;

use App\Enums\AssessmentStatus;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Registration\Models\Registration;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Assessment>
 */
class AssessmentFactory extends Factory
{
    protected $model = Assessment::class;

    public function definition(): array
    {
        return [
            'registration_id' => Registration::factory(),
            'assessment_schedule_id' => null,
            'assessor_id' => null,
            'status' => AssessmentStatus::InProgress,
            'started_at' => now(),
        ];
    }
}
