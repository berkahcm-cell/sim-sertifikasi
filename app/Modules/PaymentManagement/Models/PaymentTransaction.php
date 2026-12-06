<?php

namespace App\Modules\PaymentManagement\Models;

use App\Enums\PaymentStatus;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentTransaction extends ModuleModel
{
    protected $fillable = [
        'payment_id',
        'transaction_reference',
        'gateway',
        'type',
        'amount',
        'status',
        'payload',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'status' => PaymentStatus::class,
            'payload' => 'array',
            'processed_at' => 'datetime',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
