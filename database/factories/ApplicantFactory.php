<?php

namespace Database\Factories;

use App\Enums\EntityStatus;
use App\Modules\ApplicantManagement\Models\Applicant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Applicant>
 */
class ApplicantFactory extends Factory
{
    protected $model = Applicant::class;

    public function definition(): array
    {
        return [
            'user_id' => null,
            'nik' => fake()->unique()->numerify('################'),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'gender' => fake()->randomElement(['L', 'P']),
            'birth_place' => fake()->city(),
            'birth_date' => fake()->date('Y-m-d', '-18 years'),
            'address' => fake()->address(),
            'city' => fake()->city(),
            'province' => fake()->state(),
            'district' => fake()->city(),
            'village' => 'Desa '.fake()->word(),
            'postal_code' => fake()->postcode(),
            'education_level' => 'SMK',
            'occupation' => fake()->jobTitle(),
            'institution_name' => fake()->company(),
            'position' => fake()->jobTitle(),
            'status' => EntityStatus::Active,
            'is_active' => true,
        ];
    }
}
