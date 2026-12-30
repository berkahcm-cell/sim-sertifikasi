<?php

namespace App\Modules\WhatsAppNotification\Models;

use App\Models\User;
use App\Modules\WhatsAppNotification\Enums\WhatsAppMessageStatus;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Registration\Models\Registration;
use App\Modules\UserManagement\Models\Assessor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsAppNotificationLog extends Model
{
    protected $table = 'whatsapp_notification_logs';

    protected $fillable = [
        'applicant_id',
        'registration_id',
        'sender_user_id',
        'assessor_id',
        'sender_role',
        'sender_phone_snapshot',
        'recipient_phone_snapshot',
        'template_id',
        'message_body',
        'status',
        'prepared_at',
        'opened_at',
        'confirmed_sent_at',
        'confirmation_note',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'status' => WhatsAppMessageStatus::class,
            'prepared_at' => 'datetime',
            'opened_at' => 'datetime',
            'confirmed_sent_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_user_id');
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(Assessor::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(WhatsAppMessageTemplate::class, 'template_id');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term): void {
            $query->where('recipient_phone_snapshot', 'ilike', "%{$term}%")
                ->orWhere('sender_phone_snapshot', 'ilike', "%{$term}%")
                ->orWhere('message_body', 'ilike', "%{$term}%")
                ->orWhereHas('applicant', fn (Builder $q) => $q->where('name', 'ilike', "%{$term}%"))
                ->orWhereHas('registration', fn (Builder $q) => $q->where('registration_number', 'ilike', "%{$term}%"));
        });
    }

    public function statusLabel(): string
    {
        return $this->status?->label() ?? '-';
    }

    public function senderRoleLabel(): string
    {
        return \App\Enums\UserRole::tryFrom((string) $this->sender_role)?->label()
            ?? ucfirst(str_replace('_', ' ', (string) $this->sender_role));
    }
}
