<?php

namespace Database\Factories;

use App\Enums\InvoiceStatus;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Payments\Models\Invoice;
use App\Modules\Registration\Models\Registration;
use App\Modules\SchemeManagement\Models\Scheme;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    protected $model = Invoice::class;

    public function definition(): array
    {
        $amount = fake()->numberBetween(250000, 2500000);

        return [
            'invoice_number' => 'INV/TEST/'.now()->format('Y').'/'.fake()->unique()->numerify('######'),
            'registration_id' => Registration::factory(),
            'applicant_id' => Applicant::factory(),
            'scheme_id' => Scheme::factory(),
            'mitra_id' => null,
            'tuk_id' => null,
            'subtotal' => $amount,
            'discount_amount' => 0,
            'additional_fee' => 0,
            'total_amount' => $amount,
            'currency' => 'IDR',
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'invoice_status' => InvoiceStatus::Draft,
            'notes' => null,
        ];
    }

    public function issued(): static
    {
        return $this->state(fn (array $attributes): array => [
            'invoice_status' => InvoiceStatus::Issued,
            'issued_at' => now(),
        ]);
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'invoice_status' => InvoiceStatus::Paid,
            'issued_at' => now(),
        ]);
    }

    public function overdue(): static
    {
        return $this->state(fn (array $attributes): array => [
            'invoice_status' => InvoiceStatus::Overdue,
            'due_date' => now()->subDays(2)->toDateString(),
        ]);
    }
}
