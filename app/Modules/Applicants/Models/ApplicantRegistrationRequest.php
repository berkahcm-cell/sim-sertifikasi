<?php

namespace App\Modules\Applicants\Models;

use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicantRegistrationRequest extends ModuleModel
{
    protected $fillable = [
        'uuid',
        'name',
        'nik',
        'birth_place',
        'birth_date',
        'gender',
        'email',
        'phone',
        'address',
        'password',
        'terms_accepted_at',
        'status',
        'verification_sent_at',
        'expires_at',
        'verified_at',
        'user_id',
        'applicant_id',
        'ip_hash',
        'user_agent_hash',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'terms_accepted_at' => 'datetime',
            'verification_sent_at' => 'datetime',
            'expires_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }

    public function isPending(): bool
    {
        return $this->status === 'pending_verification';
    }

    public function isVerified(): bool
    {
        return $this->status === 'verified';
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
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
