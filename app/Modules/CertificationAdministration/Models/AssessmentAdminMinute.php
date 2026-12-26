<?php

namespace App\Modules\CertificationAdministration\Models;

use App\Models\User;
use App\Modules\CertificationAdministration\Support\MinuteStatus;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * Berita acara asesmen.
 *
 * Berita acara final bersifat immutable. Perubahan hanya melalui revisi yang
 * membuat baris versi baru dengan alasan dan riwayat; field pembukuan
 * (status_current, arsip, audit update) tetap boleh berubah.
 */
class AssessmentAdminMinute extends ModuleModel
{
    /** @var list<string> */
    private const FINAL_BOOKKEEPING_FIELDS = [
        'is_current',
        'archived_at',
        'updated_by',
        'updated_at',
    ];

    protected $fillable = [
        'minutes_number',
        'assessment_schedule_id',
        'version',
        'status',
        'is_current',
        'title',
        'meeting_date',
        'venue',
        'tuk_name_snapshot',
        'tuk_address_snapshot',
        'scheme_name_snapshot',
        'scheme_version_snapshot',
        'assessor_summary_snapshot',
        'participant_snapshot',
        'registered_count',
        'present_count',
        'absent_count',
        'late_count',
        'excused_count',
        'unconfirmed_count',
        'summary',
        'obstacles',
        'special_notes',
        'prepared_by',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
        'finalized_by',
        'finalized_at',
        'revision_of_id',
        'revision_reason',
        'content_hash',
        'archived_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'status' => MinuteStatus::class,
            'is_current' => 'boolean',
            'meeting_date' => 'date',
            'assessor_summary_snapshot' => 'array',
            'participant_snapshot' => 'array',
            'registered_count' => 'integer',
            'present_count' => 'integer',
            'absent_count' => 'integer',
            'late_count' => 'integer',
            'excused_count' => 'integer',
            'unconfirmed_count' => 'integer',
            'reviewed_at' => 'datetime',
            'finalized_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $minute): void {
            $minute->version = $minute->version ?: 1;
            $minute->status = $minute->status instanceof MinuteStatus ? $minute->status : MinuteStatus::Draft;
            $minute->is_current = $minute->is_current ?? true;
        });

        static::updating(function (self $minute): void {
            $original = $minute->getOriginal('status');
            $originalStatus = $original instanceof MinuteStatus ? $original : MinuteStatus::tryFrom((string) $original);

            if ($originalStatus !== MinuteStatus::Final) {
                return;
            }

            $forbidden = array_diff(array_keys($minute->getDirty()), self::FINAL_BOOKKEEPING_FIELDS);

            if ($forbidden !== []) {
                throw new LogicException('Berita acara final bersifat immutable. Buat revisi beralasan untuk mengubah isi.');
            }
        });

        static::deleting(function (): void {
            throw new LogicException('Berita acara asesmen tidak boleh dihapus. Gunakan arsip atau revisi beralasan.');
        });
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(AssessmentSchedule::class, 'assessment_schedule_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function preparer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    public function revisionOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'revision_of_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(self::class, 'revision_of_id')->orderBy('version');
    }

    public function scopeCurrent(Builder $query): Builder
    {
        return $query->where('is_current', true);
    }

    public function scopeFinal(Builder $query): Builder
    {
        return $query->where('status', MinuteStatus::Final->value);
    }

    public function isFinal(): bool
    {
        return $this->status === MinuteStatus::Final;
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function computedHash(): string
    {
        return hash('sha256', json_encode([
            'schedule_id' => $this->assessment_schedule_id,
            'version' => $this->version,
            'title' => $this->title,
            'meeting_date' => $this->meeting_date?->format('Y-m-d'),
            'venue' => $this->venue,
            'counts' => [
                $this->registered_count,
                $this->present_count,
                $this->absent_count,
                $this->late_count,
                $this->excused_count,
                $this->unconfirmed_count,
            ],
            'summary' => $this->summary,
            'obstacles' => $this->obstacles,
            'special_notes' => $this->special_notes,
            'participants' => $this->participant_snapshot,
            'assessors' => $this->assessor_summary_snapshot,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '');
    }
}
