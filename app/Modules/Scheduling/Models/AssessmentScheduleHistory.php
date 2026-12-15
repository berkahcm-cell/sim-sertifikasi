<?php

namespace App\Modules\Scheduling\Models;

use App\Models\User;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentScheduleHistory extends ModuleModel
{
    protected $fillable = [
        'assessment_schedule_id',
        'action',
        'old_values',
        'new_values',
        'notes',
        'actor_id',
        'acted_at',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'acted_at' => 'datetime',
        ];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(AssessmentSchedule::class, 'assessment_schedule_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function actionLabel(): string
    {
        return match ($this->action) {
            'created' => 'Jadwal dibuat',
            'updated' => 'Jadwal diubah',
            'published' => 'Jadwal dibuka',
            'confirmed' => 'Jadwal dikonfirmasi',
            'started' => 'Asesmen dimulai',
            'completed' => 'Jadwal selesai',
            'rescheduled' => 'Jadwal dijadwalkan ulang',
            'cancelled' => 'Jadwal dibatalkan',
            'participant_added' => 'Peserta ditambahkan',
            'participant_confirmed' => 'Peserta dikonfirmasi',
            'participant_cancelled' => 'Peserta dibatalkan',
            'participant_transferred' => 'Peserta dipindahkan',
            'participant_completed' => 'Peserta selesai',
            default => $this->action,
        };
    }
}
