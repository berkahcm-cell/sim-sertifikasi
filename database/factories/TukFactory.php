<?php

namespace Database\Factories;

use App\Enums\EntityStatus;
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
            'address' => fake()->address(),
            'city' => fake()->city(),
            'province' => fake()->state(),
            'postal_code' => fake()->postcode(),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->unique()->companyEmail(),
            'contact_person' => fake()->name(),
            'capacity' => fake()->numberBetween(10, 100),
            'facilities' => ['ruang_asesmen' => 2, 'komputer' => 10],
            'status' => EntityStatus::Active,
            'is_active' => true,
        ];
    }
}
