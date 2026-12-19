<?php

namespace App\Modules\Payments\Models;

use App\Enums\PaymentRecordStatus;
use App\Modules\PaymentManagement\Models\Payment;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentHistory extends ModuleModel
{
    protected $fillable = [
        'payment_id',
        'action',
        'previous_status',
        'new_status',
        'reason',
        'notes',
        'performed_by',
        'performed_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'performed_at' => 'datetime',
            'metadata' => 'array',
            'previous_status' => PaymentRecordStatus::class,
            'new_status' => PaymentRecordStatus::class,
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
