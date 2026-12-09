<?php

namespace Database\Factories;

use App\Enums\TukStatus;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\TUKManagement\Models\Tuk;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tuk>
 */
class TukFactory extends Factory
{
    protected $model = Tuk::class;

    public function definition(): array
    {
        return [
            'mitra_id' => Mitra::factory(),
            'code' => 'TUK-'.fake()->unique()->numerify('######'),
            'name' => 'TUK '.fake()->city(),
            'type' => 'mandiri',
            'address' => fake()->address(),
            'city' => fake()->city(),
            'province' => fake()->state(),
            'district' => fake()->city(),
            'village' => 'Desa '.fake()->word(),
            'postal_code' => fake()->postcode(),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->unique()->companyEmail(),
            'contact_person' => fake()->name(),
            'contact_position' => 'Pengelola TUK',
            'contact_phone' => fake()->phoneNumber(),
            'contact_email' => fake()->unique()->companyEmail(),
            'capacity' => fake()->numberBetween(10, 100),
            'facilities' => ['ruang_asesmen' => 2, 'komputer' => 10],
            'status' => TukStatus::Active,
            'is_active' => true,
            'valid_from' => now()->subYear()->toDateString(),
            'valid_until' => now()->addYear()->toDateString(),
        ];
    }
}
