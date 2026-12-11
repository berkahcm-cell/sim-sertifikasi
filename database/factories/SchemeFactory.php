<?php

namespace Database\Factories;

use App\Enums\SchemeStatus;
use App\Modules\SchemeManagement\Models\Scheme;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Scheme>
 */
class SchemeFactory extends Factory
{
    protected $model = Scheme::class;

    public function definition(): array
    {
        return [
            'code' => 'SKM-'.fake()->unique()->numerify('######'),
            'name' => 'Skema '.fake()->jobTitle(),
            'type' => 'okupasi',
            'description' => fake()->paragraph(),
            'requirements' => fake()->sentence(),
            'document_number' => 'DOK-DEV-'.fake()->unique()->numerify('####'),
            'version' => '1.0',
            'status' => SchemeStatus::Active,
            'effective_from' => now()->subMonths(6)->toDateString(),
            'effective_until' => now()->addYear()->toDateString(),
            'review_date' => now()->addMonths(6)->toDateString(),
            'notes' => 'Data pengujian.',
            'published_at' => now(),
            'is_active' => true,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (): array => [
            'status' => SchemeStatus::Draft,
            'published_at' => null,
            'is_active' => false,
        ]);
    }
}
