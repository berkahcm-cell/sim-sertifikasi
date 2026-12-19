<?php

namespace App\Modules\Payments\Models;

use App\Models\User;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentSetting extends ModuleModel
{
    protected $fillable = [
        'bank_name',
        'bank_account_name',
        'bank_account_number',
        'payment_instructions',
        'due_days',
        'allow_cash',
        'allow_partial',
        'partial_minimum',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'due_days' => 'integer',
            'allow_cash' => 'boolean',
            'allow_partial' => 'boolean',
            'partial_minimum' => 'decimal:2',
        ];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
