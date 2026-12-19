<?php

namespace App\Modules\PaymentManagement\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentStatus;
use App\Models\FileAttachment;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Payments\Models\Invoice;
use App\Modules\Payments\Models\PaymentGatewayTransaction;
use App\Modules\Payments\Models\PaymentHistory;
use App\Modules\Payments\Models\PaymentProof;
use App\Modules\Registration\Models\Registration;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends ModuleModel
{
    protected $fillable = [
        'payment_number',
        'registration_id',
        'invoice_id',
        'applicant_id',
        'invoice_number',
        'amount',
        'currency',
        'method',
        'payment_method',
        'payment_channel',
        'transaction_reference',
        'payment_date',
        'status',
        'payment_status',
        'due_date',
        'paid_at',
        'proof_path',
        'notes',
        'verified_by',
        'verified_at',
        'rejection_reason',
        'created_by',
        'updated_by',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'status' => PaymentStatus::class,
            'payment_status' => PaymentRecordStatus::class,
            'payment_method' => PaymentMethod::class,
            'payment_date' => 'date',
            'due_date' => 'date',
            'paid_at' => 'datetime',
            'verified_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    public function proofs(): HasMany
    {
        return $this->hasMany(PaymentProof::class)->latest('id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(PaymentHistory::class)->latest('id');
    }

    public function gatewayTransactions(): HasMany
    {
        return $this->hasMany(PaymentGatewayTransaction::class)->latest('id');
    }

    public function attachments(): BelongsToMany
    {
        return $this->belongsToMany(FileAttachment::class, 'payment_proofs', 'payment_id', 'attachment_id')->withTimestamps();
    }

    public function scopeVerified(Builder $query): Builder
    {
        return $query->where('payment_status', PaymentRecordStatus::Verified->value);
    }

    public function scopeAwaitingVerification(Builder $query): Builder
    {
        return $query->whereIn('payment_status', [
            PaymentRecordStatus::Submitted->value,
            PaymentRecordStatus::UnderReview->value,
        ]);
    }

    public function isVerified(): bool
    {
        return $this->payment_status === PaymentRecordStatus::Verified;
    }

    public function statusLabel(): string
    {
        return $this->payment_status?->label() ?? $this->status?->label() ?? '-';
    }
}
