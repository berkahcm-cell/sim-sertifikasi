<?php

namespace Database\Factories;

use App\Enums\CertificationFeeStatus;
use App\Modules\Payments\Models\CertificationFee;
use App\Modules\SchemeManagement\Models\Scheme;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CertificationFee>
 */
class CertificationFeeFactory extends Factory
{
    protected $model = CertificationFee::class;

    public function definition(): array
    {
        return [
            'scheme_id' => Scheme::factory(),
            'mitra_id' => null,
            'fee_name' => 'Biaya Sertifikasi '.fake()->word(),
            'fee_description' => fake()->sentence(),
            'amount' => fake()->numberBetween(250000, 2500000),
            'currency' => 'IDR',
            'effective_from' => now()->subMonth()->toDateString(),
            'effective_until' => null,
            'status' => CertificationFeeStatus::Active,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['status' => CertificationFeeStatus::Inactive]);
    }
}
