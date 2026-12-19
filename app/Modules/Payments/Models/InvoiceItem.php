<?php

namespace App\Modules\Payments\Models;

use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends ModuleModel
{
    protected $fillable = [
        'invoice_id',
        'fee_id',
        'description',
        'quantity',
        'unit_price',
        'subtotal',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'metadata' => 'array',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function fee(): BelongsTo
    {
        return $this->belongsTo(CertificationFee::class, 'fee_id');
    }
}
