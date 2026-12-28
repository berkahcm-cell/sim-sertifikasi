<?php

namespace App\Modules\Payments\Models;

use App\Enums\CertificationFeeStatus;
use App\Models\User;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CertificationFee extends ModuleModel
{
    protected $fillable = [
        'scheme_id',
        'mitra_id',
        'fee_name',
        'fee_description',
        'amount',
        'currency',
        'effective_from',
        'effective_until',
        'status',
        'is_public',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'effective_from' => 'date',
            'effective_until' => 'date',
            'status' => CertificationFeeStatus::class,
            'is_public' => 'boolean',
        ];
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(Scheme::class);
    }

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(Mitra::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class, 'fee_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', CertificationFeeStatus::Active->value);
    }

    public function scopePublic(Builder $query): Builder
    {
        return $query->where('is_public', true);
    }

    public function scopeEffectiveOn(Builder $query, string $date): Builder
    {
        return $query->whereDate('effective_from', '<=', $date)
            ->where(function (Builder $q) use ($date): void {
                $q->whereNull('effective_until')->orWhereDate('effective_until', '>=', $date);
            });
    }

    public function isUsed(): bool
    {
        return $this->invoiceItems()->exists();
    }
}
