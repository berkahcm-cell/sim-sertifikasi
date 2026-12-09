<?php

namespace Database\Factories;

use App\Enums\AssessorStatus;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\UserManagement\Models\Assessor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Assessor>
 */
class AssessorFactory extends Factory
{
    protected $model = Assessor::class;

    public function definition(): array
    {
        return [
            'user_id' => null,
            'mitra_id' => Mitra::factory(),
            'tuk_id' => null,
            'registration_number' => 'ASR-'.fake()->unique()->numerify('######'),
            'name' => fake()->name(),
            'title' => fake()->randomElement(['S.Kom.', 'M.T.', 'S.Pd.', 'M.Pd.', null]),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'national_id' => fake()->unique()->numerify('################'),
            'address' => fake()->address(),
            'certificate_number' => 'SERT-ASR-'.fake()->unique()->numerify('######'),
            'certified_at' => now()->subYears(2)->toDateString(),
            'certificate_expires_at' => now()->addYears(3)->toDateString(),
            'status' => AssessorStatus::Active,
            'is_active' => true,
        ];
    }
}
