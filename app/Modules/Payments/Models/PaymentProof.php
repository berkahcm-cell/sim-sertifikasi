<?php

namespace App\Modules\Payments\Models;

use App\Models\User;
use App\Modules\PaymentManagement\Models\Payment;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentProof extends ModuleModel
{
    protected $fillable = [
        'payment_id',
        'attachment_id',
        'storage_path',
        'original_filename',
        'mime_type',
        'file_size',
        'checksum',
        'uploaded_by',
        'uploaded_at',
    ];

    protected function casts(): array
    {
        return [
            'uploaded_at' => 'datetime',
            'file_size' => 'integer',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
