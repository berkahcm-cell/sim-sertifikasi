<?php

namespace App\Modules\PhysicalCertificationAdministration\Services;

use App\Models\User;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentPrintLog;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentRecord;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentSignatory;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentTemplate;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentVersion;
use App\Modules\PhysicalCertificationAdministration\Support\DocumentStatus;
use App\Modules\PhysicalCertificationAdministration\Support\DocumentType;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Alur dokumen fisik: draft -> menunggu pemeriksaan -> perlu revisi/disetujui
 * -> final -> dicetak -> diarsipkan, serta pembatalan dan koreksi berversi.
 */
final class PhysicalDocumentWorkflowService
{
    public function __construct(
        private readonly PhysicalSourceDataService $source,
        private readonly PhysicalDocumentNumberService $numbers,
        private readonly AuditLogService $audit,
    ) {}

    public function ensureDraft(User $actor, AssessmentSchedule $schedule, DocumentType $type, ?Request $request = null): PhysicalDocumentRecord
    {
        $registryKey = $schedule->id.':'.$type->value;
        $existing = PhysicalDocumentRecord::query()->where('registry_key', $registryKey)->first();

        if ($existing) {
            return $existing;
        }

        $template = PhysicalDocumentTemplate::query()
            ->where('kind', 'internal_lsp')
            ->where('is_active', true)
            ->forType($type->value)
            ->orderByRaw("CASE WHEN document_type = ? THEN 0 ELSE 1 END", [$type->value])
            ->orderBy('id')
            ->first();

        $content = $this->source->contentFor($type, $schedule);

        return DB::transaction(function () use ($actor, $schedule, $type, $registryKey, $template, $content, $request): PhysicalDocumentRecord {
            $record = PhysicalDocumentRecord::create([
                'registry_key' => $registryKey,
                'document_type' => $type->value,
                'title' => $this->source->titleFor($type, $schedule),
                'version' => 1,
                'status' => DocumentStatus::Draft->value,
                'assessment_schedule_id' => $schedule->id,
                'tuk_id' => $schedule->tuk_id,
                'scheme_id' => $schedule->scheme_id,
                'mitra_id' => $schedule->mitra_id,
                'physical_document_template_id' => $template?->id,
                'created_by' => $actor->getKey(),
                'content' => $content,
                'source_snapshot' => $content,
                'snapshot_hash' => $this->hash($content),
            ]);

            foreach ($this->source->signerDefaults($type, $schedule) as $signer) {
                $record->signatories()->create($signer);
            }

            $this->audit->recordEvent(
                $actor,
                'physical_admin.document_created',
                $record->getMorphClass(),
                $record->id,
                null,
                $this->auditContext($record, $actor),
                'Membuat draft dokumen '.$type->label().'.',
                $request,
            );

            return $record->refresh();
        });
    }

    /**
     * Hanya catatan/baris manual yang boleh diubah; data hasil, rekomendasi,
     * keputusan, dan sertifikat selalu berasal dari modul berwenang.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateDraft(PhysicalDocumentRecord $record, array $data, User $actor, ?Request $request = null): PhysicalDocumentRecord
    {
        $this->assertEditable($record);

        $content = $record->content ?? [];
        foreach (['notes', 'statement', 'manual_rows'] as $key) {
            if (array_key_exists($key, $data)) {
                $content[$key] = $data[$key];
            }
        }
        $content['internal_label'] = config('sim_serti.physical_admin.internal_label', 'DOKUMEN INTERNAL LSP KOMSINDO');

        $oldStatus = $record->status;
        $record->content = $content;
        $record->source_snapshot = $content;
        $record->snapshot_hash = $this->hash($content);
        $record->save();

        if (! empty($data['signatories']) && is_array($data['signatories'])) {
            $this->replaceSignatories($record, $data['signatories']);
        }

        $this->audit->record(
            $actor,
            'physical_admin.document_updated',
            $record,
            ['status' => $oldStatus],
            $this->auditContext($record, $actor),
            'Memperbarui draf dokumen '.$record->typeLabel().'.',
            $request,
        );

        return $record->refresh();
    }

    public function refreshDraft(PhysicalDocumentRecord $record, User $actor, ?Request $request = null): PhysicalDocumentRecord
    {
        $this->assertEditable($record);
        $type = DocumentType::tryFrom((string) $record->document_type);
        $schedule = $record->schedule;

        if (! $type || ! $schedule) {
            throw ValidationException::withMessages(['document' => 'Sumber jadwal dokumen tidak ditemukan.']);
        }

        $content = $this->source->contentFor($type, $schedule);
        $record->content = $content;
        $record->source_snapshot = $content;
        $record->snapshot_hash = $this->hash($content);
        $record->save();

        $this->audit->record($actor, 'physical_admin.document_refreshed', $record, null, $this->auditContext($record, $actor), 'Menyegarkan data sumber draft dokumen.', $request);

        return $record->refresh();
    }

    public function submitForReview(PhysicalDocumentRecord $record, User $actor, ?Request $request = null): PhysicalDocumentRecord
    {
        $this->assertStatus($record, [DocumentStatus::Draft, DocumentStatus::NeedRevision]);

        $record->fill([
            'status' => DocumentStatus::UnderReview->value,
            'submitted_at' => now(),
        ])->save();

        $this->auditEvent($actor, 'physical_admin.document_submitted', $record, $request, 'Mengajukan dokumen untuk pemeriksaan.');

        return $record->refresh();
    }

    public function approve(PhysicalDocumentRecord $record, User $actor, ?string $note = null, ?Request $request = null): PhysicalDocumentRecord
    {
        $this->assertStatus($record, [DocumentStatus::UnderReview]);

        $record->fill([
            'status' => DocumentStatus::Approved->value,
            'reviewed_by' => $actor->getKey(),
            'reviewed_at' => now(),
            'approved_by' => $actor->getKey(),
            'approved_at' => now(),
        ])->save();

        $this->audit->record($actor, 'physical_admin.document_approved', $record, null, [...$this->auditContext($record, $actor), 'note' => $note], 'Menyetujui dokumen fisik.', $request);

        return $record->refresh();
    }

    public function requestRevision(PhysicalDocumentRecord $record, User $actor, string $reason, ?Request $request = null): PhysicalDocumentRecord
    {
        $this->assertStatus($record, [DocumentStatus::UnderReview]);
        $this->assertReason($reason);

        $record->fill([
            'status' => DocumentStatus::NeedRevision->value,
            'reviewed_by' => $actor->getKey(),
            'reviewed_at' => now(),
            'revision_reason' => trim($reason),
        ])->save();

        $this->audit->record($actor, 'physical_admin.document_revision_requested', $record, null, [...$this->auditContext($record, $actor), 'reason' => trim($reason)], 'Meminta revisi dokumen fisik.', $request);

        return $record->refresh();
    }

    public function finalize(PhysicalDocumentRecord $record, User $actor, ?Request $request = null): PhysicalDocumentRecord
    {
        $this->assertStatus($record, [DocumentStatus::Approved]);

        $type = DocumentType::tryFrom((string) $record->document_type);
        if (! $type) {
            throw ValidationException::withMessages(['document_type' => 'Jenis dokumen tidak dikenal.']);
        }

        $schedule = $record->schedule;
        if (! $schedule) {
            throw ValidationException::withMessages(['document' => 'Jadwal kegiatan tidak ditemukan.']);
        }

        $this->validateFinalization($type, $schedule, $record);

        $record->document_number ??= $this->numbers->generate($type->numberType(), $actor, null, $request);
        $record->status = DocumentStatus::Final->value;
        $record->finalized_by = $actor->getKey();
        $record->finalized_at = now();
        $record->content = $record->content ?? $this->source->contentFor($type, $schedule);

        if ($type === DocumentType::BeritaAcaraPelaksanaan) {
            // Draft dapat dibuat sebelum kegiatan; saat finalisasi, status
            // verifikasi pelaksanaan disinkronkan dari data sumber terkini.
            $fresh = $this->source->source($schedule);
            $content = $record->content ?? [];
            $content['verification'] = $fresh['verification'];
            $content['activity']['status'] = $fresh['activity']['status'];
            $content['activity']['status_label'] = $fresh['activity']['status_label'];
            $content['summary'] = $fresh['summary'];
            $record->content = $content;
        }

        $record->source_snapshot = $record->content;
        $record->snapshot_hash = $this->hash($record->content);
        $record->save();

        PhysicalDocumentVersion::query()->firstOrCreate(
            ['physical_document_record_id' => $record->id, 'version' => $record->version],
            [
                'status' => $record->status,
                'document_number' => $record->document_number,
                'content' => $record->content,
                'snapshot_hash' => $record->snapshot_hash,
                'revision_reason' => $record->revision_reason,
                'created_by' => $actor->getKey(),
            ],
        );

        $this->audit->record($actor, 'physical_admin.document_finalized', $record, null, $this->auditContext($record, $actor), 'Memfinalisasi dokumen '.$type->label().' dengan nomor '.$record->document_number.'.', $request);

        return $record->refresh();
    }

    public function cancel(PhysicalDocumentRecord $record, User $actor, string $reason, ?Request $request = null): PhysicalDocumentRecord
    {
        if ($record->isFinal()) {
            throw ValidationException::withMessages(['status' => 'Dokumen final tidak dapat dibatalkan langsung; gunakan koreksi berversi.']);
        }
        if ($record->status === DocumentStatus::Cancelled->value) {
            return $record;
        }
        $this->assertReason($reason);

        // Nomor yang sudah terlanjur dibuat tetap disimpan dan tidak dipakai ulang.
        $record->fill([
            'status' => DocumentStatus::Cancelled->value,
            'cancelled_at' => now(),
            'cancel_reason' => trim($reason),
        ])->save();

        $this->audit->record($actor, 'physical_admin.document_cancelled', $record, null, [...$this->auditContext($record, $actor), 'reason' => trim($reason)], 'Membatalkan dokumen fisik; nomor dipertahankan.', $request);

        return $record->refresh();
    }

    public function correct(PhysicalDocumentRecord $record, User $actor, string $reason, ?Request $request = null): PhysicalDocumentRecord
    {
        if (! in_array($record->statusEnum(), [DocumentStatus::Final, DocumentStatus::Printed], true)) {
            throw ValidationException::withMessages(['status' => 'Hanya dokumen final/dicetak yang dapat dikoreksi dengan versi baru.']);
        }
        $this->assertReason($reason);
        $type = DocumentType::tryFrom((string) $record->document_type);
        $schedule = $record->schedule;
        if (! $type || ! $schedule) {
            throw ValidationException::withMessages(['document' => 'Sumber dokumen tidak ditemukan.']);
        }

        return DB::transaction(function () use ($record, $actor, $reason, $type, $schedule, $request): PhysicalDocumentRecord {
            $this->storeVersion($record, $actor, 'Versi sebelum koreksi: '.trim($reason));

            $previousVersion = $record->version;
            $newContent = $this->source->contentFor($type, $schedule);
            $newContent['correction_note'] = trim($reason);
            $newContent['previous_version'] = $previousVersion;

            $record->allowVersionedCorrection = true;
            try {
                $record->fill([
                    'version' => $previousVersion + 1,
                    'status' => DocumentStatus::Draft->value,
                    'revision_reason' => trim($reason),
                    'content' => $newContent,
                    'source_snapshot' => $newContent,
                    'snapshot_hash' => $this->hash($newContent),
                    'submitted_at' => null,
                    'reviewed_at' => null,
                    'reviewed_by' => null,
                    'approved_at' => null,
                    'approved_by' => null,
                    'finalized_at' => null,
                    'finalized_by' => null,
                ])->save();
            } finally {
                $record->allowVersionedCorrection = false;
            }

            $this->audit->record($actor, 'physical_admin.document_corrected', $record, ['version' => $previousVersion], [...$this->auditContext($record, $actor), 'reason' => trim($reason)], 'Membuat versi koreksi dokumen final.', $request);

            return $record->refresh();
        });
    }

    /**
     * @param  array{copies?: int, metadata?: array<string, mixed>}  $options
     */
    public function logPrint(PhysicalDocumentRecord $record, User $actor, string $format = 'html', string $purpose = 'print', array $options = [], ?Request $request = null): PhysicalDocumentPrintLog
    {
        $request ??= request();

        return DB::transaction(function () use ($record, $actor, $format, $purpose, $options, $request): PhysicalDocumentPrintLog {
            $log = PhysicalDocumentPrintLog::create([
                'physical_document_record_id' => $record->id,
                'printed_by' => $actor->getKey(),
                'user_role' => $actor->preferredRole()?->value,
                'tuk_id' => $record->tuk_id,
                'assessment_schedule_id' => $record->assessment_schedule_id,
                'document_type' => $record->document_type,
                'document_number' => $record->document_number,
                'version' => $record->version,
                'format' => $format,
                'purpose' => $purpose,
                'copies' => max(1, (int) ($options['copies'] ?? 1)),
                'printed_at' => now(),
                'ip_hash' => $request->ip() ? hash('sha256', $request->ip()) : null,
                'metadata' => $options['metadata'] ?? null,
            ]);

            if ($purpose !== 'preview' && in_array($record->statusEnum(), [DocumentStatus::Final, DocumentStatus::Printed], true)) {
                $record->print_count = (int) $record->print_count + 1;
                $record->printed_at = now();
                if ($record->status === DocumentStatus::Final->value) {
                    $record->status = DocumentStatus::Printed->value;
                }
                $record->save();
            }

            $this->audit->recordEvent(
                $actor,
                'physical_admin.document_printed',
                $record->getMorphClass(),
                $record->id,
                null,
                [...$this->auditContext($record, $actor), 'format' => $format, 'purpose' => $purpose],
                'Mencetak/mengekspor dokumen '.$record->typeLabel().'.',
                $request,
            );

            return $log;
        });
    }

    public function archive(PhysicalDocumentRecord $record, User $actor, ?Request $request = null): PhysicalDocumentRecord
    {
        $this->assertStatus($record, [DocumentStatus::Final, DocumentStatus::Printed]);
        $record->fill(['status' => DocumentStatus::Archived->value, 'archived_at' => now()])->save();
        $this->auditEvent($actor, 'physical_admin.document_archived', $record, $request, 'Mengarsipkan dokumen final.');

        return $record->refresh();
    }

    /**
     * @param  list<array<string, mixed>>  $signatories
     */
    public function replaceSignatories(PhysicalDocumentRecord $record, array $signatories): void
    {
        $record->signatories()->delete();
        foreach (array_values($signatories) as $index => $signer) {
            $record->signatories()->create([
                'role_label' => trim((string) ($signer['role_label'] ?? 'Penandatangan')),
                'position' => trim((string) ($signer['position'] ?? '')) ?: null,
                'name' => trim((string) ($signer['name'] ?? '')) ?: null,
                'organization' => trim((string) ($signer['organization'] ?? '')) ?: null,
                'authorization_note' => trim((string) ($signer['authorization_note'] ?? '')) ?: null,
                'is_manual' => true,
                'approved_at' => $record->approved_at,
                'sort_order' => $index + 1,
            ]);
        }
    }

    public function validateFinalization(DocumentType $type, AssessmentSchedule $schedule, PhysicalDocumentRecord $record): void
    {
        $fresh = $this->source->source($schedule);
        $verification = $fresh['verification'] ?? [];
        $errors = [];

        if ($schedule->status?->value === 'cancelled') {
            $errors[] = 'Jadwal kegiatan dibatalkan; dokumen tidak dapat difinalisasi.';
        }

        if ($type === DocumentType::BeritaAcaraPelaksanaan && empty($verification['execution_data_verified'])) {
            $errors[] = 'Berita Acara Pelaksanaan hanya dapat difinalisasi setelah jadwal berstatus selesai (completed) dan data pelaksanaan terverifikasi.';
        }

        if ($type === DocumentType::SuratTugasAsesor && empty($fresh['assessors'])) {
            $errors[] = 'Surat tugas memerlukan minimal satu penugasan asesor yang sah (accepted/confirmed/completed).';
        }

        if ($type === DocumentType::RekapHasilAsesmen && empty($fresh['completed_results'])) {
            $errors[] = 'Rekap hasil memerlukan hasil asesmen yang telah selesai/direview.';
        }

        if ($type === DocumentType::RekapKeputusanSertifikasi && empty($fresh['final_decisions'])) {
            $errors[] = 'Rekap keputusan memerlukan minimal satu keputusan sertifikasi final yang berlaku.';
        }

        if ($type === DocumentType::SuratKeteranganTuk && ! $schedule->tuk_id) {
            $errors[] = 'Surat keterangan TUK memerlukan data TUK pada jadwal.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(['finalization' => $errors]);
        }
    }

    private function assertEditable(PhysicalDocumentRecord $record): void
    {
        $this->assertStatus($record, [DocumentStatus::Draft, DocumentStatus::NeedRevision]);
    }

    /** @param list<DocumentStatus> $allowed */
    private function assertStatus(PhysicalDocumentRecord $record, array $allowed): void
    {
        $status = $record->statusEnum();
        if (! $status || ! in_array($status, $allowed, true)) {
            throw ValidationException::withMessages(['status' => 'Status dokumen saat ini ('.$record->statusLabel().') tidak mengizinkan tindakan ini.']);
        }
    }

    private function assertReason(string $reason): void
    {
        if (mb_strlen(trim($reason)) < 5) {
            throw ValidationException::withMessages(['reason' => 'Alasan wajib diisi minimal 5 karakter.']);
        }
    }

    private function storeVersion(PhysicalDocumentRecord $record, User $actor, ?string $reason = null): void
    {
        PhysicalDocumentVersion::query()->firstOrCreate(
            ['physical_document_record_id' => $record->id, 'version' => $record->version],
            [
                'status' => $record->status,
                'document_number' => $record->document_number,
                'content' => $record->content,
                'snapshot_hash' => $record->snapshot_hash,
                'revision_reason' => $reason ?? $record->revision_reason,
                'created_by' => $actor->getKey(),
            ],
        );
    }

    /** @param array<string, mixed> $content */
    private function hash(array $content): string
    {
        return hash('sha256', (string) json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /** @return array<string, mixed> */
    private function auditContext(PhysicalDocumentRecord $record, User $actor): array
    {
        return [
            'user_id' => $actor->id,
            'role' => $actor->preferredRole()?->value,
            'tuk_id' => $record->tuk_id,
            'assessment_schedule_id' => $record->assessment_schedule_id,
            'document_type' => $record->document_type,
            'document_number' => $record->document_number,
            'version' => $record->version,
            'status' => $record->status,
        ];
    }

    private function auditEvent(User $actor, string $action, PhysicalDocumentRecord $record, ?Request $request, string $summary): void
    {
        $this->audit->recordEvent(
            $actor,
            $action,
            $record->getMorphClass(),
            $record->id,
            null,
            $this->auditContext($record, $actor),
            $summary,
            $request,
        );
    }
}
