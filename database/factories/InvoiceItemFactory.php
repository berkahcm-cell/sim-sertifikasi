<?php

namespace Database\Factories;

use App\Modules\Payments\Models\Invoice;
use App\Modules\Payments\Models\InvoiceItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvoiceItem>
 */
class InvoiceItemFactory extends Factory
{
    protected $model = InvoiceItem::class;

    public function definition(): array
    {
        $amount = fake()->numberBetween(100000, 2000000);

        return [
            'invoice_id' => Invoice::factory(),
            'fee_id' => null,
            'description' => 'Biaya sertifikasi',
            'quantity' => 1,
            'unit_price' => $amount,
            'subtotal' => $amount,
        ];
    }
}
