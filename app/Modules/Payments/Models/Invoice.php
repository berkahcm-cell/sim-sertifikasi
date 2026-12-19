<?php

namespace App\Modules\Payments\Models;

use App\Enums\InvoiceStatus;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\PaymentManagement\Models\Payment;
use App\Modules\Registration\Models\Registration;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Invoice extends ModuleModel
{
    protected $fillable = [
        'invoice_number',
        'registration_id',
        'applicant_id',
        'scheme_id',
        'mitra_id',
        'tuk_id',
        'subtotal',
        'discount_amount',
        'additional_fee',
        'total_amount',
        'currency',
        'invoice_date',
        'due_date',
        'invoice_status',
        'notes',
        'issued_at',
        'cancelled_at',
        'cancel_reason',
        'created_by',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'due_date' => 'date',
            'issued_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'invoice_status' => InvoiceStatus::class,
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'additional_fee' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'metadata' => 'array',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(Scheme::class);
    }

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(Mitra::class);
    }

    public function tuk(): BelongsTo
    {
        return $this->belongsTo(Tuk::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(InvoiceHistory::class)->latest('id');
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function verifiedAmount(): float
    {
        return (float) $this->payments()
            ->where('payment_status', 'verified')
            ->sum('amount');
    }

    public function outstandingAmount(): float
    {
        return max(0, (float) $this->total_amount - $this->verifiedAmount());
    }

    public function isOverdue(): bool
    {
        return $this->invoice_status !== InvoiceStatus::Paid
            && $this->invoice_status !== InvoiceStatus::Cancelled
            && $this->due_date
            && $this->due_date->isPast()
            && $this->due_date->toDateString() < now()->toDateString();
    }

    public function isPastDue(): bool
    {
        return $this->due_date !== null
            && $this->due_date->toDateString() < now('Asia/Jakarta')->toDateString();
    }

    public function scopeOutstanding(Builder $query): Builder
    {
        return $query->whereIn('invoice_status', [InvoiceStatus::Issued->value, InvoiceStatus::PartiallyPaid->value, InvoiceStatus::Overdue->value]);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term): void {
            $query->where('invoice_number', 'ilike', "%{$term}%")
                ->orWhereHas('applicant', fn (Builder $q) => $q->where('name', 'ilike', "%{$term}%"))
                ->orWhereHas('registration', fn (Builder $q) => $q->where('registration_number', 'ilike', "%{$term}%"));
        });
    }
}
