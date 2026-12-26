<?php

namespace App\Modules\CertificationAdministration\Services;

use App\Models\User;
use App\Modules\CertificationAdministration\Models\AssessmentAdminDocument;
use App\Modules\CertificationAdministration\Models\AssessmentAdminDocumentHistory;
use App\Modules\CertificationAdministration\Models\AssessmentAdminMinute;
use App\Modules\CertificationAdministration\Models\AssessmentAdminPrintLog;
use App\Modules\CertificationAdministration\Support\DocumentStatus;
use App\Modules\CertificationAdministration\Support\DocumentType;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Registri tunggal dokumen administrasi dan riwayat cetak.
 *
 * Nomor dibuat hanya saat dokumen menjadi final/dicetak. Baris registri final
 * tidak diubah isinya; pencetakan ulang hanya menambah counter dan riwayat.
 */
final class DocumentRegistryService
{
    public function __construct(
        private readonly DocumentNumberGenerator $numbers,
        private readonly AuditLogService $audit,
    ) {}

    /**
     * Pastikan draf dokumen ada untuk kunci registri tertentu.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function ensureDraft(DocumentType $type, string $registryKey, array $attributes, User $actor): AssessmentAdminDocument
    {
        return DB::transaction(function () use ($type, $registryKey, $attributes, $actor): AssessmentAdminDocument {
            $existing = AssessmentAdminDocument::query()->where('registry_key', $registryKey)->lockForUpdate()->first();

            if ($existing) {
                return $existing;
            }

            $document = AssessmentAdminDocument::create([
                'registry_key' => $registryKey,
                'document_type' => $type->value,
                'status' => DocumentStatus::Draft->value,
                'version' => 1,
                'created_by' => $actor->getKey(),
                'metadata' => [
                    'internal_label' => config('sim_serti.assessment_admin.internal_label', 'DOKUMEN INTERNAL LSP KOMSINDO'),
                ],
                ...$attributes,
            ]);

            $this->history($document, 'created', null, DocumentStatus::Draft->value, $document->version, $actor, null, ['registry_key' => $registryKey]);

            $this->audit->record($actor, 'assessment_admin.document_created', $document, null, [
                'document_type' => $type->value,
                'version' => $document->version,
            ], 'Membuat draf dokumen administrasi.', request());

            return $document;
        });
    }

    /**
     * Daftarkan berita acara ke registri (dipanggil saat create/review/finalize/revisi).
     */
    public function ensureForMinute(AssessmentAdminMinute $minute, User $actor, ?AssessmentAdminMinute $revisionOf = null, ?string $reason = null): AssessmentAdminDocument
    {
        return DB::transaction(function () use ($minute, $actor, $revisionOf, $reason): AssessmentAdminDocument {
            $key = 'minutes:'.$minute->getKey();
            $existing = AssessmentAdminDocument::query()->where('registry_key', $key)->lockForUpdate()->first();
            $minute->loadMissing('schedule');

            if ($existing) {
                return $existing;
            }

            $document = AssessmentAdminDocument::create([
                'registry_key' => $key,
                'document_type' => DocumentType::Minutes->value,
                'document_number' => $minute->minutes_number,
                'title' => $minute->title,
                'version' => $minute->version,
                'status' => $minute->status->registryStatus()->value,
                'assessment_schedule_id' => $minute->assessment_schedule_id,
                'registration_id' => null,
                'applicant_id' => null,
                'tuk_id' => $minute->schedule?->tuk_id,
                'scheme_id' => $minute->schedule?->scheme_id,
                'assessor_id' => null,
                'created_by' => $minute->created_by ?? $actor->getKey(),
                'finalized_by' => $minute->finalized_by,
                'revision_of_id' => $revisionOf ? AssessmentAdminDocument::query()->where('registry_key', 'minutes:'.$revisionOf->getKey())->value('id') : null,
                'revision_reason' => $reason,
                'source_type' => AssessmentAdminMinute::class,
                'source_id' => $minute->getKey(),
                'content_hash' => $minute->content_hash,
                'metadata' => [
                    'minute_version' => $minute->version,
                    'schedule_number' => $minute->schedule?->schedule_number,
                    'internal_label' => config('sim_serti.assessment_admin.internal_label', 'DOKUMEN INTERNAL LSP KOMSINDO'),
                ],
            ]);

            $this->history($document, $revisionOf ? 'revision_created' : 'created', null, $document->status, $document->version, $actor, $reason, ['minute_id' => $minute->getKey()]);

            return $document;
        });
    }

    public function syncMinuteStatus(AssessmentAdminMinute $minute, User $actor, string $action, ?string $reason = null): void
    {
        DB::transaction(function () use ($minute, $actor, $action, $reason): void {
            $document = AssessmentAdminDocument::query()->where('registry_key', 'minutes:'.$minute->getKey())->lockForUpdate()->first();

            if ($document === null) {
                $document = $this->ensureForMinute($minute, $actor);
                $document = AssessmentAdminDocument::query()->whereKey($document->getKey())->lockForUpdate()->firstOrFail();
            }

            if ($document->status === DocumentStatus::Final->value && $action !== 'archived') {
                // Berita acara final tidak diubah; aksi perubahan harus lewat revisi.
                return;
            }

            $from = (string) $document->status;
            $to = $minute->status->registryStatus()->value;
            if ($action === 'archived') {
                $to = DocumentStatus::Archived->value;
            }

            $document->forceFill([
                'status' => $to,
                'document_number' => $minute->minutes_number ?: $document->document_number,
                'version' => $minute->version,
                'content_hash' => $minute->content_hash ?: $document->content_hash,
                'finalized_by' => $minute->finalized_by ?: $document->finalized_by,
                'archived_at' => $action === 'archived' ? now() : $document->archived_at,
            ])->save();

            $this->history($document, $action, $from, $to, $minute->version, $actor, $reason, ['minute_id' => $minute->getKey()]);
        });
    }

    public function supersedeMinuteDocument(AssessmentAdminMinute $oldMinute, AssessmentAdminMinute $newMinute, User $actor, string $reason): void
    {
        DB::transaction(function () use ($oldMinute, $newMinute, $actor, $reason): void {
            $old = AssessmentAdminDocument::query()->where('registry_key', 'minutes:'.$oldMinute->getKey())->lockForUpdate()->first();

            if ($old) {
                $from = (string) $old->status;
                $old->forceFill(['status' => DocumentStatus::Superseded->value])->save();
                $this->history($old, 'superseded', $from, DocumentStatus::Superseded->value, $old->version, $actor, $reason, ['revision_minute_id' => $newMinute->getKey()]);
            }
        });
    }

    /**
     * Finalisasi nomor + catat cetak/PDF.
     *
     * @param  array<string, mixed>  $context
     */
    public function recordPrint(
        AssessmentAdminDocument $document,
        User $actor,
        Request $request,
        string $format = 'html',
        array $context = [],
        bool $finalize = true,
    ): AssessmentAdminDocument {
        return DB::transaction(function () use ($document, $actor, $request, $format, $context, $finalize): AssessmentAdminDocument {
            $locked = AssessmentAdminDocument::query()->whereKey($document->getKey())->lockForUpdate()->firstOrFail();
            $type = DocumentType::from((string) $locked->document_type);
            $action = match ($format) {
                'pdf' => 'pdf',
                'docx' => 'docx',
                default => 'print',
            };
            $fromStatus = (string) $locked->status;

            if ($finalize && ! $locked->isFinal()) {
                if (blank($locked->document_number)) {
                    $locked->document_number = $this->numbers->generate($type, $actor, null, $request);
                }

                $locked->status = DocumentStatus::Final->value;
                $locked->finalized_by = $actor->getKey();
            }

            $locked->print_count = (int) $locked->print_count + 1;
            $locked->first_printed_at ??= now();
            $locked->last_printed_at = now();

            if (isset($context['content_hash']) && blank($locked->content_hash)) {
                $locked->content_hash = (string) $context['content_hash'];
            }

            $locked->save();

            if ($finalize && $fromStatus !== DocumentStatus::Final->value && $fromStatus !== DocumentStatus::Archived->value) {
                $this->history($locked, 'finalized', $fromStatus, DocumentStatus::Final->value, $locked->version, $actor, null, [
                    'document_number' => $locked->document_number,
                    'format' => $format,
                ]);
            }

            $this->history($locked, $action, $locked->status, $locked->status, $locked->version, $actor, null, [
                'format' => $format,
                'print_count' => $locked->print_count,
            ]);

            AssessmentAdminPrintLog::create([
                'document_type' => $locked->document_type,
                'document_number' => $locked->document_number,
                'assessment_admin_document_id' => $locked->getKey(),
                'assessment_schedule_id' => $locked->assessment_schedule_id,
                'registration_id' => $locked->registration_id,
                'applicant_id' => $locked->applicant_id,
                'tuk_id' => $locked->tuk_id,
                'scheme_id' => $locked->scheme_id,
                'assessor_id' => $locked->assessor_id,
                'printed_by' => $actor->getKey(),
                'action' => $action,
                'format' => $format,
                'ip_address' => $request->ip() ? hash('sha256', (string) $request->ip()) : null,
                'user_agent' => $request->userAgent() ? substr(hash('sha256', (string) $request->userAgent()), 0, 64) : null,
                'notes' => $context['notes'] ?? null,
                'created_at' => now(),
            ]);

            $this->audit->recordEvent($actor, 'assessment_admin.'.$action, AssessmentAdminDocument::class, $locked->getKey(), null, [
                'document_type' => $locked->document_type,
                'document_number' => $locked->document_number,
                'version' => $locked->version,
                'format' => $format,
            ], 'Mencetak dokumen administrasi internal.', $request);

            return $locked->refresh();
        });
    }

    /** @param array<string, mixed>|null $snapshot */
    public function history(
        AssessmentAdminDocument $document,
        string $action,
        ?string $fromStatus,
        ?string $toStatus,
        ?int $version,
        ?User $actor,
        ?string $reason = null,
        ?array $snapshot = null,
    ): AssessmentAdminDocumentHistory {
        return AssessmentAdminDocumentHistory::create([
            'assessment_admin_document_id' => $document->getKey(),
            'action' => $action,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'version' => $version,
            'reason' => $reason,
            'snapshot' => $snapshot,
            'changed_by' => $actor?->getKey(),
            'created_at' => now(),
        ]);
    }

    public function markUnderReview(AssessmentAdminDocument $document, User $actor, string $action = 'reviewed'): void
    {
        DB::transaction(function () use ($document, $actor, $action): void {
            $locked = AssessmentAdminDocument::query()->whereKey($document->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->isFinal()) {
                return;
            }

            $from = (string) $locked->status;
            $locked->forceFill([
                'status' => $action === 'reviewed' ? DocumentStatus::Reviewed->value : DocumentStatus::UnderReview->value,
                'reviewed_by' => $actor->getKey(),
            ])->save();

            $this->history($locked, $action, $from, (string) $locked->status, $locked->version, $actor);
        });
    }
}
