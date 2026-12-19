<?php

namespace App\Modules\Payments\Models;

use App\Models\User;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceHistory extends ModuleModel
{
    protected $fillable = [
        'invoice_id',
        'action',
        'previous_status',
        'new_status',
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
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
