<?php

namespace App\Modules\CertificationAdministration\Services;

use App\Models\User;
use App\Modules\CertificationAdministration\Models\AssessmentAdminDocument;
use App\Modules\CertificationAdministration\Models\AssessmentAdminMinute;
use App\Modules\CertificationAdministration\Support\DocumentType;
use App\Modules\CertificationAdministration\Support\MinuteStatus;
use App\Modules\CertificationAdministration\Support\TemplateType;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Alur berita acara asesmen: draf dari data jadwal nyata, review, finalisasi
 * bernomor, revisi beralasan, arsip, dan pencetakan. Versi final tidak pernah
 * diubah isinya; perubahan hanya lewat revisi versi baru dengan riwayat.
 */
final class AssessmentMinuteService
{
    public function __construct(
        private readonly AssessmentAdminScopeService $scope,
        private readonly AttendanceService $attendance,
        private readonly DocumentRegistryService $registry,
        private readonly DocumentNumberGenerator $numbers,
        private readonly AuditLogService $audit,
    ) {}

    /** @return array<string, mixed> */
    public function snapshot(AssessmentSchedule $schedule): array
    {
        $schedule->loadMissing(['scheme', 'schemeVersion', 'tuk', 'mitra', 'creator']);
        $attendance = $this->attendance->applicantData($schedule);
        $summary = $attendance['summary'];
        $participants = [];
        foreach ($attendance['rows'] as $row) {
            $participants[] = [
                'applicant' => $row['applicant'],
                'registration' => $row['registration'],
                'status' => $row['status'],
                'check_in' => $row['check_in'],
                'check_out' => $row['check_out'],
                'notes' => $row['notes'],
            ];
        }

        $assessors = [];
        foreach ($this->attendance->assessorData($schedule)['rows'] as $row) {
            $assessors[] = [
                'name' => $row['name'],
                'registration' => $row['registration'],
                'role' => $row['role'],
                'status' => $row['assignment_status'],
            ];
        }

        $venue = trim(implode(' / ', array_filter([
            $schedule->location_name,
            $schedule->room_name,
            $schedule->tuk?->name ?? $schedule->tuk_name_snapshot,
        ])));

        return [
            'title' => 'Berita Acara Asesmen - '.($schedule->schedule_number ?: $schedule->displayTitle()),
            'meeting_date' => $schedule->assessment_date?->toDateString(),
            'venue' => $venue ?: null,
            'tuk_name_snapshot' => $schedule->tuk?->name ?? $schedule->tuk_name_snapshot,
            'tuk_address_snapshot' => $schedule->tuk?->address ?? $schedule->tuk_address_snapshot,
            'scheme_name_snapshot' => $schedule->scheme?->name ?? $schedule->scheme_name_snapshot,
            'scheme_version_snapshot' => $schedule->schemeVersion?->version ?? $schedule->scheme_version_snapshot,
            'assessor_summary_snapshot' => $assessors,
            'participant_snapshot' => $participants,
            'registered_count' => count($participants),
            'present_count' => $summary['hadir'],
            'absent_count' => $summary['tidak_hadir'],
            'late_count' => $summary['terlambat'],
            'excused_count' => $summary['izin'],
            'unconfirmed_count' => $summary['belum_konfirmasi'],
        ];
    }

    /** @param array<string, mixed> $data */
    public function create(User $actor, AssessmentSchedule $schedule, array $data, Request $request): AssessmentAdminMinute
    {
        $schedule = $this->scope->schedule($actor, $schedule->getKey());
        $snapshot = $this->snapshot($schedule);

        $minute = DB::transaction(function () use ($actor, $schedule, $data, $snapshot, $request): AssessmentAdminMinute {
            $minute = AssessmentAdminMinute::create([
                ...$snapshot,
                'assessment_schedule_id' => $schedule->getKey(),
                'version' => 1,
                'status' => MinuteStatus::Draft,
                'is_current' => true,
                'summary' => $this->nullable($data['summary'] ?? null),
                'obstacles' => $this->nullable($data['obstacles'] ?? null),
                'special_notes' => $this->nullable($data['special_notes'] ?? null),
                'prepared_by' => $actor->getKey(),
                'created_by' => $actor->getKey(),
                'updated_by' => $actor->getKey(),
            ]);
            $minute->forceFill(['content_hash' => $minute->computedHash()])->save();
            $this->registry->ensureForMinute($minute, $actor);
            $this->audit->record($actor, 'assessment_admin.minute_created', $minute, null, $minute->only(['assessment_schedule_id', 'version', 'status']), 'Membuat draf berita acara asesmen.', $request);

            return $minute->refresh();
        });

        return $minute;
    }

    public function review(AssessmentAdminMinute $minute, User $actor, array $data, Request $request): AssessmentAdminMinute
    {
        if ($minute->status !== MinuteStatus::Draft) {
            throw ValidationException::withMessages(['status' => 'Hanya berita acara berstatus draf yang dapat direview.']);
        }

        return DB::transaction(function () use ($minute, $actor, $data, $request): AssessmentAdminMinute {
            $minute->fill([
                'status' => MinuteStatus::Reviewed,
                'reviewed_by' => $actor->getKey(),
                'reviewed_at' => now(),
                'review_notes' => $this->nullable($data['review_notes'] ?? null),
                'updated_by' => $actor->getKey(),
            ])->save();
            $this->registry->ensureForMinute($minute, $actor);
            $this->registry->markUnderReview(
                AssessmentAdminDocument::query()->where('registry_key', 'minutes:'.$minute->getKey())->firstOrFail(),
                $actor,
                'reviewed',
            );
            $this->audit->record($actor, 'assessment_admin.minute_reviewed', $minute, null, ['status' => 'reviewed'], 'Melakukan review berita acara asesmen.', $request);

            return $minute->refresh();
        });
    }

    public function finalize(AssessmentAdminMinute $minute, User $actor, Request $request): AssessmentAdminMinute
    {
        if ($minute->status !== MinuteStatus::Reviewed || $minute->reviewed_by === null) {
            throw ValidationException::withMessages(['status' => 'Berita acara harus berstatus sudah direview sebelum difinalisasi.']);
        }

        return DB::transaction(function () use ($minute, $actor, $request): AssessmentAdminMinute {
            $locked = AssessmentAdminMinute::query()->whereKey($minute->getKey())->lockForUpdate()->firstOrFail();
            if ($locked->status !== MinuteStatus::Reviewed) {
                throw ValidationException::withMessages(['status' => 'Status berita acara telah berubah.']);
            }
            $period = now(config('sim_serti.assessment_admin.timezone', 'Asia/Jakarta'))->format('Y');
            $number = $this->numbers->generate(DocumentType::Minutes, $actor, $period, $request);

            $locked->fill([
                'minutes_number' => $number,
                'status' => MinuteStatus::Final,
                'is_current' => true,
                'finalized_by' => $actor->getKey(),
                'finalized_at' => now(),
                'updated_by' => $actor->getKey(),
            ])->save();

            $document = $this->registry->ensureForMinute($locked, $actor);
            $this->registry->syncMinuteStatus($locked, $actor, 'finalized');
            if ($locked->revision_of_id) {
                $old = AssessmentAdminMinute::query()->find($locked->revision_of_id);
                if ($old) {
                    $this->registry->supersedeMinuteDocument($old, $locked, $actor, (string) $locked->revision_reason);
                    $old->forceFill(['is_current' => false, 'updated_by' => $actor->getKey()])->save();
                }
            }
            $this->audit->record($actor, 'assessment_admin.minute_finalized', $locked, null, ['status' => 'final', 'minutes_number' => $number, 'version' => $locked->version], 'Mefinalisasi berita acara asesmen.', $request);

            return $locked->refresh();
        });
    }

    public function revise(AssessmentAdminMinute $minute, User $actor, string $reason, Request $request): AssessmentAdminMinute
    {
        $reason = trim($reason);
        $minLength = max(1, (int) config('sim_serti.assessment_admin.minutes_min_reason_length', 5));

        if (mb_strlen($reason) < $minLength) {
            throw ValidationException::withMessages(['revision_reason' => "Alasan revisi minimal {$minLength} karakter."]);
        }
        if (! $minute->isFinal() || ! $minute->is_current || $minute->archived_at !== null) {
            throw ValidationException::withMessages(['status' => 'Revisi hanya dapat dibuat dari berita acara final yang berlaku.']);
        }
        if (AssessmentAdminMinute::query()->where('revision_of_id', $minute->getKey())->where('status', '!=', MinuteStatus::Final->value)->exists()) {
            throw ValidationException::withMessages(['status' => 'Masih ada revisi draf yang belum difinalisasi.']);
        }

        return DB::transaction(function () use ($minute, $actor, $reason, $request): AssessmentAdminMinute {
            $old = AssessmentAdminMinute::query()->whereKey($minute->getKey())->lockForUpdate()->firstOrFail();
            $new = AssessmentAdminMinute::create([
                'minutes_number' => null,
                'assessment_schedule_id' => $old->assessment_schedule_id,
                'version' => max(1, (int) $old->version) + 1,
                'status' => MinuteStatus::Draft,
                'is_current' => false,
                'title' => $old->title,
                'meeting_date' => $old->meeting_date,
                'venue' => $old->venue,
                'tuk_name_snapshot' => $old->tuk_name_snapshot,
                'tuk_address_snapshot' => $old->tuk_address_snapshot,
                'scheme_name_snapshot' => $old->scheme_name_snapshot,
                'scheme_version_snapshot' => $old->scheme_version_snapshot,
                'assessor_summary_snapshot' => $old->assessor_summary_snapshot,
                'participant_snapshot' => $old->participant_snapshot,
                'registered_count' => $old->registered_count,
                'present_count' => $old->present_count,
                'absent_count' => $old->absent_count,
                'late_count' => $old->late_count,
                'excused_count' => $old->excused_count,
                'unconfirmed_count' => $old->unconfirmed_count,
                'summary' => $old->summary,
                'obstacles' => $old->obstacles,
                'special_notes' => $old->special_notes,
                'prepared_by' => $old->prepared_by,
                'reviewed_by' => null,
                'reviewed_at' => null,
                'review_notes' => null,
                'finalized_by' => null,
                'finalized_at' => null,
                'revision_of_id' => $old->getKey(),
                'revision_reason' => $reason,
                'created_by' => $actor->getKey(),
                'updated_by' => $actor->getKey(),
            ]);
            $new->forceFill(['content_hash' => $new->computedHash()])->save();
            $this->registry->ensureForMinute($new, $actor, $old, $reason);
            $this->audit->record($actor, 'assessment_admin.minute_revision_created', $new, null, ['revision_of_id' => $old->getKey(), 'reason' => $reason, 'version' => $new->version], 'Membuat revisi beralasan berita acara asesmen.', $request);

            return $new->refresh();
        });
    }

    public function archive(AssessmentAdminMinute $minute, User $actor, Request $request): AssessmentAdminMinute
    {
        if (! $minute->isFinal() || $minute->archived_at !== null) {
            throw ValidationException::withMessages(['status' => 'Hanya berita acara final yang belum diarsipkan yang dapat diarsipkan.']);
        }

        return DB::transaction(function () use ($minute, $actor, $request): AssessmentAdminMinute {
            $minute->forceFill([
                'archived_at' => now(),
                'is_current' => false,
                'updated_by' => $actor->getKey(),
            ])->save();
            $this->registry->ensureForMinute($minute, $actor);
            $this->registry->syncMinuteStatus($minute, $actor, 'archived', 'Berita acara diarsipkan.');
            $this->audit->record($actor, 'assessment_admin.minute_archived', $minute, null, ['archived_at' => now()->toIso8601String()], 'Mengarsipkan berita acara asesmen.', $request);

            return $minute->refresh();
        });
    }

    /** @return array<string, mixed> */
    public function presentData(AssessmentAdminMinute $minute, AssessmentAdminDocument $document): array
    {
        $minute->loadMissing(['schedule.tuk', 'schedule.scheme', 'preparer', 'reviewer', 'finalizer']);
        $participants = (array) $minute->participant_snapshot;
        $assessors = (array) $minute->assessor_summary_snapshot;

        $blocks = [
            ['type' => 'kv', 'title' => 'Identitas Berita Acara', 'rows' => [
                'Nomor Berita Acara' => $minute->minutes_number ?: 'DRAFT - belum bernomor',
                'Nomor Registri Dokumen' => $document->document_number ?: 'DRAFT - belum bernomor',
                'Jadwal' => ($minute->schedule?->schedule_number ?? '-').' - '.($minute->title),
                'Tanggal Rapat' => $minute->meeting_date?->format('d-m-Y') ?? '-',
                'Tempat' => $minute->venue ?: '-',
                'TUK' => $minute->tuk_name_snapshot ?: '-',
                'Alamat TUK' => $minute->tuk_address_snapshot ?: '-',
                'Skema' => ($minute->scheme_name_snapshot ?: '-').' (versi '.($minute->scheme_version_snapshot ?: '-').')',
                'Versi Berita Acara' => (string) $minute->version,
                'Status' => $minute->status->label(),
                'Disusun Oleh' => $minute->preparer?->name ?? '-',
                'Direview Oleh' => $minute->reviewer?->name ?? '-',
                'Finalisasi Oleh' => $minute->finalizer?->name ?? '-',
            ]],
            ['type' => 'table', 'title' => 'A. Kehadiran Asesi', 'headers' => ['No', 'Nama Asesi', 'No Pendaftaran', 'Status Kehadiran', 'Check-in', 'Check-out', 'Catatan'], 'rows' => array_map(
                fn (array $row, int $i): array => [
                    $i + 1,
                    $row['applicant'] ?? '-',
                    $row['registration'] ?? '-',
                    $row['status'] ?? '-',
                    $row['check_in'] ?? '-',
                    $row['check_out'] ?? '-',
                    $row['notes'] ?? '-',
                ],
                $participants,
                array_keys($participants),
            )],
            ['type' => 'kv', 'title' => 'B. Rekap Kehadiran', 'rows' => [
                'Peserta Terdaftar' => (string) $minute->registered_count,
                'Hadir' => (string) $minute->present_count,
                'Terlambat' => (string) $minute->late_count,
                'Tidak Hadir' => (string) $minute->absent_count,
                'Izin' => (string) $minute->excused_count,
                'Belum Dikonfirmasi' => (string) $minute->unconfirmed_count,
            ]],
            ['type' => 'table', 'title' => 'C. Asesor Bertugas', 'headers' => ['No', 'Nama Asesor', 'No Registrasi', 'Peran', 'Status Penugasan'], 'rows' => array_map(
                fn (array $row, int $i): array => [
                    $i + 1,
                    $row['name'] ?? '-',
                    $row['registration'] ?? '-',
                    $row['role'] ?? '-',
                    $row['status'] ?? '-',
                ],
                $assessors,
                array_keys($assessors),
            )],
            ['type' => 'kv', 'title' => 'D. Catatan Pelaksanaan', 'rows' => [
                'Ringkasan' => $minute->summary ?: '-',
                'Hambatan' => $minute->obstacles ?: '-',
                'Catatan Khusus' => $minute->special_notes ?: '-',
                'Catatan Review' => $minute->review_notes ?: '-',
                'Alasan Revisi' => $minute->revision_reason ?: '-',
            ]],
            ['type' => 'text', 'text' => 'Berita acara ini disusun dari data jadwal, peserta, kehadiran, dan penugasan asesor yang nyata pada SIM-SERTI KOMSINDO. Berita acara final bersifat immutable; perubahan hanya melalui revisi beralasan. Dokumen ini adalah dokumen internal LSP Komsindo.'],
        ];

        return [
            'document' => $document,
            'title' => 'BERITA ACARA ASESMEN',
            'subtitle' => 'Administrasi Pelaksanaan Asesmen',
            'template_type' => TemplateType::Minutes,
            'blocks' => $blocks,
            'signers' => [
                ['label' => 'Penyusun', 'name' => $minute->preparer?->name ?? '................................', 'title' => ''],
                ['label' => 'Pemeriksa / Finalisasi', 'name' => $minute->finalizer?->name ?? '................................', 'title' => 'LSP Komsindo'],
            ],
            'filename' => 'berita-acara-'.($minute->minutes_number ?: $minute->getKey()).'.pdf',
            'backUrl' => route('admin.assessment-admin.minutes.index'),
        ];
    }

    public function recordPrint(AssessmentAdminMinute $minute, User $actor, Request $request, string $format): AssessmentAdminDocument
    {
        $document = $this->registry->ensureForMinute($minute, $actor);

        return $this->registry->recordPrint($document, $actor, $request, $format, [], false);
    }

    private function nullable(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed === '' ? null : $trimmed;
    }
}
