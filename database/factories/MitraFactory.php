<?php

namespace Database\Factories;

use App\Enums\MitraStatus;
use App\Modules\PartnerManagement\Models\Mitra;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Mitra>
 */
class MitraFactory extends Factory
{
    protected $model = Mitra::class;

    public function definition(): array
    {
        return [
            'code' => 'MTR-'.fake()->unique()->numerify('######'),
            'name' => fake()->company(),
            'legal_name' => fake()->company().' PT',
            'email' => fake()->unique()->companyEmail(),
            'phone' => fake()->phoneNumber(),
            'address' => fake()->address(),
            'city' => fake()->city(),
            'province' => fake()->state(),
            'postal_code' => fake()->postcode(),
            'contact_person' => fake()->name(),
            'contact_phone' => fake()->phoneNumber(),
            'institution_type' => 'PT',
            'status' => MitraStatus::Active,
            'cooperation_started_at' => now()->subYear()->toDateString(),
            'is_active' => true,
        ];
    }
}
