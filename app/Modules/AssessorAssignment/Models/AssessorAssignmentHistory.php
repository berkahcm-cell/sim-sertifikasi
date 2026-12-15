<?php

namespace App\Modules\AssessorAssignment\Models;

use App\Models\User;
use App\Modules\Scheduling\Models\ScheduleAssessor;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessorAssignmentHistory extends ModuleModel
{
    protected $table = 'assessor_assignment_histories';

    protected $fillable = [
        'assignment_id',
        'old_status',
        'new_status',
        'action',
        'notes',
        'actor_id',
        'acted_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'acted_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(ScheduleAssessor::class, 'assignment_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function actionLabel(): string
    {
        return match ($this->action) {
            'created' => 'Penugasan dibuat',
            'offered' => 'Penawaran dikirim',
            'accepted' => 'Penugasan diterima asesor',
            'rejected' => 'Penugasan ditolak asesor',
            'confirmed' => 'Penugasan dikonfirmasi',
            'replaced' => 'Asesor diganti',
            'cancelled' => 'Penugasan dibatalkan',
            'completed' => 'Penugasan selesai',
            'requirement_updated' => 'Ketentuan penugasan diperbarui',
            default => ucfirst(str_replace('_', ' ', $this->action)),
        };
    }
}
