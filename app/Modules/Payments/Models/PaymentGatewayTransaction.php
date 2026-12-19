<?php

namespace App\Modules\Payments\Models;

use App\Modules\PaymentManagement\Models\Payment;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentGatewayTransaction extends ModuleModel
{
    protected $fillable = [
        'payment_id',
        'provider',
        'provider_transaction_id',
        'provider_reference',
        'provider_status',
        'amount',
        'currency',
        'request_payload',
        'response_payload',
        'processed_at',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'request_payload' => 'array',
            'response_payload' => 'array',
            'processed_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
