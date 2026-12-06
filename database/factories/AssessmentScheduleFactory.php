<?php

namespace Database\Factories;

use App\Enums\ScheduleStatus;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssessmentSchedule>
 */
class AssessmentScheduleFactory extends Factory
{
    protected $model = AssessmentSchedule::class;

    public function definition(): array
    {
        return [
            'schedule_number' => 'JAD-'.now()->format('Ymd').'-'.fake()->unique()->numerify('######'),
            'tuk_id' => Tuk::factory(),
            'scheme_id' => Scheme::factory(),
            'title' => 'Jadwal Asesmen '.fake()->word(),
            'assessment_date' => now()->addDays(7)->toDateString(),
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
            'status' => ScheduleStatus::Scheduled,
            'mode' => 'offline',
            'location' => fake()->address(),
        ];
    }
}
