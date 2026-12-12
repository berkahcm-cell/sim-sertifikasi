<?php

namespace Database\Factories;

use App\Enums\RegistrationStatus;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Registration\Models\Registration;
use App\Modules\SchemeManagement\Models\Scheme;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Registration>
 */
class RegistrationFactory extends Factory
{
    protected $model = Registration::class;

    public function definition(): array
    {
        return [
            'registration_number' => 'REG-'.now()->format('Ymd').'-'.fake()->unique()->numerify('######'),
            'applicant_id' => Applicant::factory(),
            'mitra_id' => null,
            'scheme_id' => Scheme::factory(),
            'tuk_id' => null,
            'status' => RegistrationStatus::Draft,
            'source' => 'self',
            'registered_at' => now(),
        ];
    }

    public function submitted(): static
    {
        return $this->state(fn (): array => [
            'status' => RegistrationStatus::Submitted,
            'submitted_at' => now(),
        ]);
    }

    public function verified(): static
    {
        return $this->state(fn (): array => [
            'status' => RegistrationStatus::Verified,
            'submitted_at' => now()->subDay(),
            'verified_at' => now(),
        ]);
    }
}
