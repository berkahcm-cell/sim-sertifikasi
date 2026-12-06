<?php

namespace App\Modules\Scheduling\Models;

use App\Enums\AttendanceStatus;
use App\Models\User;
use App\Modules\Registration\Models\Registration;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceRecord extends ModuleModel
{
    protected $fillable = [
        'assessment_schedule_id',
        'registration_id',
        'status',
        'check_in_at',
        'check_out_at',
        'notes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => AttendanceStatus::class,
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
        ];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(AssessmentSchedule::class, 'assessment_schedule_id');
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
