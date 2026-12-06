<?php

namespace App\Modules\PaymentManagement\Models;

use App\Enums\PaymentStatus;
use App\Modules\Registration\Models\Registration;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends ModuleModel
{
    protected $fillable = [
        'registration_id',
        'invoice_number',
        'amount',
        'currency',
        'method',
        'status',
        'due_date',
        'paid_at',
        'proof_path',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'status' => PaymentStatus::class,
            'due_date' => 'date',
            'paid_at' => 'datetime',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }
}
