<?php

namespace Database\Factories;

use App\Modules\UserManagement\Models\Assessor;
use App\Modules\UserManagement\Models\AssessorQualification;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssessorQualification>
 */
class AssessorQualificationFactory extends Factory
{
    protected $model = AssessorQualification::class;

    public function definition(): array
    {
        return [
            'assessor_id' => Assessor::factory(),
            'type' => fake()->randomElement(['sertifikasi', 'lisensi', 'pelatihan']),
            'name' => 'Kualifikasi '.fake()->unique()->word(),
            'document_number' => 'KUAL-'.fake()->unique()->numerify('######'),
            'issuer' => fake()->company(),
            'issued_at' => now()->subYears(2)->toDateString(),
            'expires_at' => now()->addYears(2)->toDateString(),
            'is_active' => true,
            'notes' => null,
        ];
    }
}
