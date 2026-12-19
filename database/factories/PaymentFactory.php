<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentStatus;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\PaymentManagement\Models\Payment;
use App\Modules\Payments\Models\Invoice;
use App\Modules\Registration\Models\Registration;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        $amount = fake()->numberBetween(100000, 2000000);

        return [
            'payment_number' => 'PAY/TEST/'.now()->format('Y').'/'.fake()->unique()->numerify('######'),
            'registration_id' => Registration::factory(),
            'invoice_id' => Invoice::factory(),
            'applicant_id' => Applicant::factory(),
            'invoice_number' => 'INV/TEST/'.fake()->unique()->numerify('######'),
            'amount' => $amount,
            'currency' => 'IDR',
            'method' => PaymentMethod::BankTransfer->value,
            'payment_method' => PaymentMethod::BankTransfer,
            'payment_date' => now()->toDateString(),
            'status' => PaymentStatus::Pending,
            'payment_status' => PaymentRecordStatus::Pending,
        ];
    }

    public function submitted(): static
    {
        return $this->state(fn (): array => ['payment_status' => PaymentRecordStatus::Submitted]);
    }

    public function verified(): static
    {
        return $this->state(fn (): array => [
            'payment_status' => PaymentRecordStatus::Verified,
            'status' => PaymentStatus::Paid,
            'paid_at' => now(),
            'verified_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (): array => [
            'payment_status' => PaymentRecordStatus::Rejected,
            'status' => PaymentStatus::Failed,
            'rejection_reason' => 'Bukti tidak sesuai.',
        ]);
    }
}
