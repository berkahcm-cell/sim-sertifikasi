<?php

namespace App\Modules\UserManagement\Models;

use App\Models\User;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessorRegistrationRequest extends ModuleModel
{
    protected $fillable = [
        'uuid',
        'name',
        'title',
        'national_id',
        'competency_field',
        'certificate_number',
        'email',
        'phone',
        'address',
        'password',
        'terms_accepted_at',
        'status',
        'verification_sent_at',
        'expires_at',
        'verified_at',
        'verified_by',
        'verification_method',
        'rejected_at',
        'rejected_by',
        'rejection_reason',
        'resend_count',
        'user_id',
        'assessor_id',
        'ip_hash',
        'user_agent_hash',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'terms_accepted_at' => 'datetime',
            'verification_sent_at' => 'datetime',
            'expires_at' => 'datetime',
            'verified_at' => 'datetime',
            'rejected_at' => 'datetime',
            'resend_count' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(Assessor::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function rejecter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    /**
     * @param  Builder<AssessorRegistrationRequest>  $query
     * @return Builder<AssessorRegistrationRequest>
     */
    public function scopeSearch($query, ?string $term)
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $like = '%'.strtolower($term).'%';

        return $query->where(function ($builder) use ($like, $term): void {
            $builder->whereRaw('lower(name) like ?', [$like])
                ->orWhereRaw('lower(email) like ?', [$like])
                ->orWhere('national_id', 'like', '%'.$term.'%')
                ->orWhereRaw('lower(uuid) like ?', [$like]);
        });
    }

    public function isPending(): bool
    {
        return $this->status === 'pending_verification';
    }

    public function isVerified(): bool
    {
        return $this->status === 'verified';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function statusLabel(): string
    {
        if ($this->isVerified()) {
            return 'Terverifikasi';
        }

        if ($this->isRejected()) {
            return 'Ditolak';
        }

        if ($this->isExpired()) {
            return 'Kedaluwarsa';
        }

        return match ($this->status) {
            'pending_verification' => 'Menunggu Verifikasi',
            'expired' => 'Kedaluwarsa',
            default => (string) $this->status,
        };
    }

    public function statusBadgeClass(): string
    {
        if ($this->isVerified()) {
            return 'success';
        }

        if ($this->isRejected()) {
            return 'danger';
        }

        if ($this->isExpired() || $this->status === 'expired') {
            return 'warning';
        }

        return 'secondary';
    }

    public function maskedEmail(): string
    {
        $parts = explode('@', (string) $this->email, 2);
        $local = $parts[0] ?? '';
        $domain = $parts[1] ?? '';
        $visible = mb_substr($local, 0, 2);

        return $visible.str_repeat('*', max(mb_strlen($local) - 2, 2)).($domain !== '' ? '@'.$domain : '');
    }
}
