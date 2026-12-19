<?php

namespace App\Modules\CertificationDecisions\Services;

use App\Enums\CertificationDecisionApprovalStatus;
use App\Enums\CertificationDecisionReviewStatus;
use App\Enums\CertificationDecisionStatus;
use App\Models\FileAttachment;
use App\Models\User;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\CertificationDecisions\Models\CertificationDecisionApproval;
use App\Modules\CertificationDecisions\Models\CertificationDecisionReview;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Registration\Models\Registration;
use App\Modules\UserManagement\Models\Assessor;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Service keputusan sertifikasi (Sprint 19).
 *
 * Keputusan dibuat manual dari laporan hasil asesmen K/BK yang telah lengkap;
 * tidak pernah otomatis dari K/BK maupun rekomendasi asesor. Modul ini tidak
 * membuat sertifikat. Semua transisi berjalan dalam transaksi, dicatat pada
 * `certification_decision_histories` dan audit log, serta menghormati aturan
 * independensi dan immutability keputusan final.
 */
class CertificationDecisionService
{
    public function __construct(
        private readonly DecisionEligibilityService $eligibility,
        private readonly DecisionNumberGenerator $numbers,
        private readonly DecisionHistoryRecorder $histories,
        private readonly AuditLogService $audit,
        private readonly NotificationService $platformNotifications,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createDraft(array $data, User $actor, Request $request): CertificationDecision
    {
        return DB::transaction(function () use ($data, $actor, $request): CertificationDecision {
            $result = AssessmentResult::query()
                ->with(['registration', 'execution'])
                ->find($data['assessment_result_id'] ?? null);

            if (! $result) {
                throw ValidationException::withMessages([
                    'assessment_result_id' => 'Laporan hasil asesmen tidak ditemukan.',
                ]);
            }

            // Kunci baris pendaftaran agar pembuatan keputusan bersamaan untuk
            // pendaftaran yang sama berjalan berurutan.
            $registration = Registration::query()
                ->whereKey($result->registration_id)
                ->lockForUpdate()
                ->first();

            if (! $registration) {
                throw ValidationException::withMessages([
                    'assessment_result_id' => 'Pendaftaran untuk hasil asesmen tidak ditemukan.',
                ]);
            }

            $eligibility = $this->eligibility->forResult($result);

            if (! $eligibility['eligible']) {
                throw ValidationException::withMessages([
                    'eligibility' => $eligibility['reasons'],
                ]);
            }

            $eligibilitySnapshot = [
                'eligible' => $eligibility['eligible'],
                'passed' => $eligibility['passed'],
                'total' => $eligibility['total'],
                'checks' => array_map(static fn (array $check): array => [
                    'key' => $check['key'],
                    'label' => $check['label'],
                    'status' => $check['status'] instanceof \BackedEnum ? $check['status']->value : (string) $check['status'],
                    'message' => $check['message'],
                ], $eligibility['checks']),
                'reasons' => $eligibility['reasons'],
            ];

            $versionNumber = ((int) CertificationDecision::query()
                ->where('registration_id', $registration->getKey())
                ->max('version_number')) + 1;

            $decision = CertificationDecision::create([
                'registration_id' => $registration->getKey(),
                'assessment_id' => $result->assessment_id,
                'assessment_result_id' => $result->getKey(),
                'assessment_execution_id' => $result->assessment_execution_id,
                'applicant_id' => $registration->applicant_id,
                'scheme_id' => $registration->scheme_id,
                'scheme_version_id' => $registration->scheme_version_id,
                'mitra_id' => $registration->mitra_id,
                'tuk_id' => $registration->tuk_id,
                'assessor_recommendation' => $result->assessor_recommendation?->value,
                'decision_number' => $this->numbers->generate(),
                'decision_status' => CertificationDecisionStatus::Draft,
                'decision_notes' => $data['decision_notes'] ?? null,
                'notes' => $data['notes'] ?? null,
                'version_number' => $versionNumber,
                'is_current' => true,
                'created_by' => $actor->getKey(),
                'updated_by' => $actor->getKey(),
                'metadata' => [
                    'eligibility' => $eligibilitySnapshot,
                    'result_number' => $result->result_number,
                    'result_version' => $result->version_number,
                ],
            ]);

            $this->histories->record(
                $decision,
                'created',
                null,
                CertificationDecisionStatus::Draft,
                'Draf keputusan sertifikasi dibuat dari laporan hasil asesmen.',
                $actor,
                [
                    'decision_number' => $decision->decision_number,
                    'version_number' => $decision->version_number,
                    'assessment_result_id' => $result->getKey(),
                    'result_number' => $result->result_number,
                ],
            );

            $this->audit->record(
                $actor,
                'certification_decision.created',
                $decision,
                null,
                [
                    'decision_number' => $decision->decision_number,
                    'decision_status' => $decision->decision_status?->value,
                    'assessment_result_id' => $result->getKey(),
                ],
                'Membuat draf keputusan sertifikasi.',
                $request,
            );

            return $decision->refresh();
        });
    }

    public function assignDecider(
        CertificationDecision $decision,
        User $decider,
        User $actor,
        Request $request,
        ?string $notes = null,
    ): CertificationDecision {
        return DB::transaction(function () use ($decision, $decider, $actor, $request, $notes): CertificationDecision {
            $locked = CertificationDecision::query()->whereKey($decision->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->isFinal()) {
                throw ValidationException::withMessages([
                    'status' => 'Keputusan final bersifat immutable dan tidak dapat diubah penugasannya.',
                ]);
            }

            if (! $locked->decision_status?->acceptsAssignment()) {
                throw ValidationException::withMessages([
                    'status' => 'Keputusan pada status saat ini tidak dapat ditugaskan.',
                ]);
            }

            $this->assertEligibleDecider($decider, 'assigned_decider_id');
            $this->assertIndependent($locked, $decider, 'assigned_decider_id');

            $oldStatus = $locked->decision_status;
            $oldDeciderId = $locked->assigned_decider_id;
            $oldDeciderName = $locked->assignedDecider?->name;
            $newStatus = in_array($oldStatus, [
                CertificationDecisionStatus::Draft,
                CertificationDecisionStatus::Returned,
                CertificationDecisionStatus::Deferred,
            ], true) ? CertificationDecisionStatus::PendingReview : $oldStatus;

            $locked->forceFill([
                'assigned_decider_id' => $decider->getKey(),
                'assigned_by' => $actor->getKey(),
                'assigned_at' => now(),
                'decision_status' => $newStatus,
                'updated_by' => $actor->getKey(),
            ])->save();

            $this->histories->record(
                $locked,
                'assigned',
                $oldStatus,
                $newStatus,
                $notes ?: 'Pengambil keputusan ditugaskan: '.$decider->name.'.',
                $actor,
                [
                    'assigned_decider_id' => $decider->getKey(),
                    'assigned_decider_name' => $decider->name,
                    'assigned_by' => $actor->getKey(),
                ],
            );

            $this->audit->record(
                $actor,
                'certification_decision.assigned',
                $locked,
                ['decision_status' => $oldStatus?->value, 'assigned_decider_id' => $oldDeciderId],
                ['decision_status' => $newStatus->value, 'assigned_decider_id' => $decider->getKey(), 'previous_decider_name' => $oldDeciderName],
                'Menugaskan pengambil keputusan sertifikasi.',
                $request,
            );

            return $locked->refresh();
        });
    }

    public function startReview(
        CertificationDecision $decision,
        User $actor,
        Request $request,
        ?string $notes = null,
    ): CertificationDecision {
        return DB::transaction(function () use ($decision, $actor, $request, $notes): CertificationDecision {
            $locked = CertificationDecision::query()->whereKey($decision->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->decision_status !== CertificationDecisionStatus::PendingReview) {
                throw ValidationException::withMessages([
                    'status' => 'Review hanya dapat dimulai pada keputusan berstatus menunggu review.',
                ]);
            }

            if ((int) $locked->assigned_decider_id !== (int) $actor->getKey()) {
                throw ValidationException::withMessages([
                    'assigned_decider_id' => 'Hanya pengambil keputusan yang ditugaskan yang dapat memulai review.',
                ]);
            }

            $oldStatus = $locked->decision_status;

            $locked->forceFill([
                'decision_status' => CertificationDecisionStatus::UnderReview,
                'updated_by' => $actor->getKey(),
            ])->save();

            CertificationDecisionReview::create([
                'certification_decision_id' => $locked->getKey(),
                'reviewer_id' => $actor->getKey(),
                'review_status' => CertificationDecisionReviewStatus::Pending,
                'review_notes' => $notes,
                'reviewed_at' => now(),
            ]);

            $this->histories->record(
                $locked,
                'review_started',
                $oldStatus,
                CertificationDecisionStatus::UnderReview,
                $notes ?: 'Review keputusan sertifikasi dimulai.',
                $actor,
            );

            $this->audit->record(
                $actor,
                'certification_decision.review_started',
                $locked,
                ['decision_status' => $oldStatus->value],
                ['decision_status' => CertificationDecisionStatus::UnderReview->value],
                'Memulai review keputusan sertifikasi.',
                $request,
            );

            return $locked->refresh();
        });
    }

    public function approve(
        CertificationDecision $decision,
        User $approver,
        User $actor,
        Request $request,
        ?string $notes = null,
    ): CertificationDecision {
        return DB::transaction(function () use ($decision, $approver, $actor, $request, $notes): CertificationDecision {
            $locked = CertificationDecision::query()->whereKey($decision->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->isFinal() || ! in_array($locked->decision_status, [
                CertificationDecisionStatus::PendingReview,
                CertificationDecisionStatus::UnderReview,
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Persetujuan hanya dapat diberikan saat keputusan menunggu atau sedang direview.',
                ]);
            }

            if ((int) $approver->getKey() !== (int) $actor->getKey()) {
                throw ValidationException::withMessages([
                    'approver' => 'Penyetuju harus bertindak atas namanya sendiri.',
                ]);
            }

            $this->assertEligibleApprover($approver);
            $this->assertIndependent($locked, $approver, 'approval', force: true, againstDecider: true);

            $existingApproval = $locked->approvals()
                ->where('approval_status', CertificationDecisionApprovalStatus::Approved->value)
                ->exists();

            if ($existingApproval) {
                throw ValidationException::withMessages([
                    'approval' => 'Keputusan ini sudah memiliki persetujuan.',
                ]);
            }

            $level = ((int) $locked->approvals()->max('approval_level')) + 1;

            CertificationDecisionApproval::create([
                'certification_decision_id' => $locked->getKey(),
                'approver_id' => $approver->getKey(),
                'approval_level' => $level,
                'approval_status' => CertificationDecisionApprovalStatus::Approved,
                'notes' => $notes,
                'approved_at' => now(),
            ]);

            $locked->forceFill([
                'approved_by' => $approver->getKey(),
                'approved_at' => now(),
                'updated_by' => $actor->getKey(),
            ])->save();

            $this->histories->record(
                $locked,
                'approved',
                $locked->decision_status,
                $locked->decision_status,
                $notes ?: 'Keputusan sertifikasi disetujui oleh penyetuju independen.',
                $actor,
                ['approver_id' => $approver->getKey(), 'approval_level' => $level],
            );

            $this->audit->record(
                $actor,
                'certification_decision.approved',
                $locked,
                null,
                ['approved_by' => $approver->getKey(), 'approval_level' => $level],
                'Mencatat persetujuan keputusan sertifikasi.',
                $request,
            );

            return $locked->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function decide(
        CertificationDecision $decision,
        array $data,
        User $actor,
        Request $request,
    ): CertificationDecision {
        return DB::transaction(function () use ($decision, $data, $actor, $request): CertificationDecision {
            $locked = CertificationDecision::query()->whereKey($decision->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->decision_status !== CertificationDecisionStatus::UnderReview) {
                throw ValidationException::withMessages([
                    'status' => 'Keputusan hanya dapat ditetapkan saat berstatus sedang direview.',
                ]);
            }

            if ((int) $locked->assigned_decider_id !== (int) $actor->getKey()) {
                throw ValidationException::withMessages([
                    'assigned_decider_id' => 'Hanya pengambil keputusan yang ditugaskan yang dapat menetapkan keputusan.',
                ]);
            }

            $this->assertEligibleDecider($actor, 'decision_status');

            $newStatus = CertificationDecisionStatus::from((string) ($data['decision_status'] ?? ''));

            if (! in_array($newStatus, [
                CertificationDecisionStatus::Competent,
                CertificationDecisionStatus::NotYetCompetent,
            ], true)) {
                throw ValidationException::withMessages([
                    'decision_status' => 'Keputusan final hanya dapat Kompeten atau Belum Kompeten.',
                ]);
            }

            $reason = trim((string) ($data['decision_reason'] ?? ''));

            if (mb_strlen($reason) < 10) {
                throw ValidationException::withMessages([
                    'decision_reason' => 'Alasan keputusan minimal 10 karakter.',
                ]);
            }

            if ((bool) config('sim_serti.certification_decision_require_second_approval', false)) {
                $approved = $locked->approvals()
                    ->where('approval_status', CertificationDecisionApprovalStatus::Approved->value)
                    ->exists();

                if (! $approved) {
                    throw ValidationException::withMessages([
                        'approval' => 'Persetujuan independen diperlukan sebelum keputusan final ditetapkan.',
                    ]);
                }
            }

            $oldStatus = $locked->decision_status;

            $locked->forceFill([
                'decision_status' => $newStatus,
                'decision_reason' => $reason,
                'decision_notes' => $data['decision_notes'] ?? $locked->decision_notes,
                'notes' => $data['notes'] ?? $locked->notes,
                'decided_by' => $actor->getKey(),
                'decided_by_name' => $actor->name,
                'decided_at' => now(),
                'effective_date' => $data['effective_date'] ?? $locked->effective_date,
                'expiry_date' => $data['expiry_date'] ?? $locked->expiry_date,
                'updated_by' => $actor->getKey(),
            ])->save();

            $pendingReview = $locked->reviews()
                ->where('review_status', CertificationDecisionReviewStatus::Pending->value)
                ->first();

            if ($pendingReview) {
                $pendingReview->forceFill([
                    'reviewer_id' => $actor->getKey(),
                    'review_status' => CertificationDecisionReviewStatus::Approved,
                    'review_notes' => $reason,
                    'reviewed_at' => now(),
                ])->save();
            } else {
                CertificationDecisionReview::create([
                    'certification_decision_id' => $locked->getKey(),
                    'reviewer_id' => $actor->getKey(),
                    'review_status' => CertificationDecisionReviewStatus::Approved,
                    'review_notes' => $reason,
                    'reviewed_at' => now(),
                ]);
            }

            $this->histories->record(
                $locked,
                'decided',
                $oldStatus,
                $newStatus,
                $reason,
                $actor,
                [
                    'decision_status' => $newStatus->value,
                    'decision_reason' => $reason,
                    'assessor_recommendation' => $locked->assessor_recommendation?->value,
                    'effective_date' => $locked->effective_date?->toDateString(),
                    'expiry_date' => $locked->expiry_date?->toDateString(),
                ],
            );

            $this->audit->record(
                $actor,
                'certification_decision.decided',
                $locked,
                ['decision_status' => $oldStatus->value],
                [
                    'decision_status' => $newStatus->value,
                    'decision_reason' => $reason,
                    'assessor_recommendation' => $locked->assessor_recommendation?->value,
                ],
                'Menetapkan keputusan sertifikasi final.',
                $request,
            );

            $fresh = $locked->refresh();
            $this->platformNotifications->certificationDecisionDecided($fresh);

            return $fresh;
        });
    }

    public function returnDecision(
        CertificationDecision $decision,
        string $reason,
        User $actor,
        Request $request,
    ): CertificationDecision {
        $reason = trim($reason);

        if (mb_strlen($reason) < 10) {
            throw ValidationException::withMessages([
                'reason' => 'Alasan pengembalian minimal 10 karakter.',
            ]);
        }

        return DB::transaction(function () use ($decision, $reason, $actor, $request): CertificationDecision {
            $locked = CertificationDecision::query()->whereKey($decision->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->decision_status, [
                CertificationDecisionStatus::PendingReview,
                CertificationDecisionStatus::UnderReview,
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Keputusan hanya dapat dikembalikan saat menunggu atau sedang direview.',
                ]);
            }

            $oldStatus = $locked->decision_status;

            $locked->forceFill([
                'decision_status' => CertificationDecisionStatus::Returned,
                'decision_reason' => $reason,
                'updated_by' => $actor->getKey(),
            ])->save();

            CertificationDecisionReview::create([
                'certification_decision_id' => $locked->getKey(),
                'reviewer_id' => $actor->getKey(),
                'review_status' => CertificationDecisionReviewStatus::Returned,
                'review_notes' => $reason,
                'reviewed_at' => now(),
            ]);

            $this->histories->record(
                $locked,
                'returned',
                $oldStatus,
                CertificationDecisionStatus::Returned,
                $reason,
                $actor,
                ['reason' => $reason],
            );

            $this->audit->record(
                $actor,
                'certification_decision.returned',
                $locked,
                ['decision_status' => $oldStatus->value],
                ['decision_status' => CertificationDecisionStatus::Returned->value, 'reason' => $reason],
                'Mengembalikan keputusan sertifikasi untuk perbaikan.',
                $request,
            );

            return $locked->refresh();
        });
    }

    public function defer(
        CertificationDecision $decision,
        string $reason,
        User $actor,
        Request $request,
    ): CertificationDecision {
        $reason = trim($reason);

        if (mb_strlen($reason) < 10) {
            throw ValidationException::withMessages([
                'reason' => 'Alasan penundaan minimal 10 karakter.',
            ]);
        }

        return DB::transaction(function () use ($decision, $reason, $actor, $request): CertificationDecision {
            $locked = CertificationDecision::query()->whereKey($decision->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->isFinal() || ! $locked->decision_status?->isInProcess()) {
                throw ValidationException::withMessages([
                    'status' => 'Keputusan pada status saat ini tidak dapat ditunda.',
                ]);
            }

            $oldStatus = $locked->decision_status;

            $locked->forceFill([
                'decision_status' => CertificationDecisionStatus::Deferred,
                'decision_reason' => $reason,
                'updated_by' => $actor->getKey(),
            ])->save();

            $this->histories->record(
                $locked,
                'deferred',
                $oldStatus,
                CertificationDecisionStatus::Deferred,
                $reason,
                $actor,
                ['reason' => $reason],
            );

            $this->audit->record(
                $actor,
                'certification_decision.deferred',
                $locked,
                ['decision_status' => $oldStatus->value],
                ['decision_status' => CertificationDecisionStatus::Deferred->value, 'reason' => $reason],
                'Menunda keputusan sertifikasi.',
                $request,
            );

            return $locked->refresh();
        });
    }

    public function cancel(
        CertificationDecision $decision,
        ?string $reason,
        User $actor,
        Request $request,
    ): CertificationDecision {
        $reason = trim((string) $reason);

        if ((bool) config('sim_serti.certification_decision_cancellation_requires_reason', true) && mb_strlen($reason) < 10) {
            throw ValidationException::withMessages([
                'reason' => 'Alasan pembatalan minimal 10 karakter.',
            ]);
        }

        return DB::transaction(function () use ($decision, $reason, $actor, $request): CertificationDecision {
            $locked = CertificationDecision::query()->whereKey($decision->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->decision_status === CertificationDecisionStatus::Cancelled) {
                throw ValidationException::withMessages([
                    'status' => 'Keputusan sudah dibatalkan.',
                ]);
            }

            if ($locked->isFinal()) {
                throw ValidationException::withMessages([
                    'status' => 'Keputusan final bersifat immutable dan tidak dapat dibatalkan langsung. Buat versi koreksi.',
                ]);
            }

            $oldStatus = $locked->decision_status;

            $locked->forceFill([
                'decision_status' => CertificationDecisionStatus::Cancelled,
                'decision_reason' => $reason ?: null,
                'revoked_at' => now(),
                'revocation_reason' => $reason ?: null,
                'is_current' => false,
                'updated_by' => $actor->getKey(),
            ])->save();

            $this->histories->record(
                $locked,
                'cancelled',
                $oldStatus,
                CertificationDecisionStatus::Cancelled,
                $reason ?: 'Keputusan dibatalkan.',
                $actor,
                ['reason' => $reason ?: null],
            );

            $this->audit->record(
                $actor,
                'certification_decision.cancelled',
                $locked,
                ['decision_status' => $oldStatus?->value],
                ['decision_status' => CertificationDecisionStatus::Cancelled->value, 'reason' => $reason ?: null],
                'Membatalkan keputusan sertifikasi.',
                $request,
            );

            return $locked->refresh();
        });
    }

    /**
     * Koreksi keputusan final: versi lama dinonaktifkan (bukan dihapus/diubah
     * isinya), lalu draf versi baru dibuat dengan tautan supersedes.
     *
     * @param  array<string, mixed>  $data
     */
    public function correctDecision(
        CertificationDecision $decision,
        array $data,
        User $actor,
        Request $request,
    ): CertificationDecision {
        if (! (bool) config('sim_serti.certification_decision_allow_correction_after_final', true)) {
            throw ValidationException::withMessages([
                'status' => 'Koreksi setelah keputusan final dinonaktifkan oleh konfigurasi.',
            ]);
        }

        $reason = trim((string) ($data['reason'] ?? ''));

        if (mb_strlen($reason) < 10) {
            throw ValidationException::withMessages([
                'reason' => 'Alasan koreksi minimal 10 karakter.',
            ]);
        }

        return DB::transaction(function () use ($decision, $data, $reason, $actor, $request): CertificationDecision {
            $registrationId = $decision->registration_id;
            Registration::query()->whereKey($registrationId)->lockForUpdate()->firstOrFail();
            $locked = CertificationDecision::query()->whereKey($decision->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->is_current || ! $locked->canBeCorrected()) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya keputusan final aktif yang dapat dikoreksi.',
                ]);
            }

            $oldStatus = $locked->decision_status;
            $oldVersion = (int) $locked->version_number;

            $versionNumber = ((int) CertificationDecision::query()
                ->where('registration_id', $registrationId)
                ->max('version_number')) + 1;

            // Unique partial index hanya mengizinkan satu keputusan current
            // non-cancelled per pendaftaran, jadi versi lama dinonaktifkan
            // terlebih dahulu di dalam transaksi yang sama.
            $locked->forceFill([
                'is_current' => false,
                'updated_by' => $actor->getKey(),
            ])->save();

            $replacement = CertificationDecision::create([
                'registration_id' => $locked->registration_id,
                'assessment_id' => $locked->assessment_id,
                'assessment_result_id' => $locked->assessment_result_id,
                'assessment_execution_id' => $locked->assessment_execution_id,
                'applicant_id' => $locked->applicant_id,
                'scheme_id' => $locked->scheme_id,
                'scheme_version_id' => $locked->scheme_version_id,
                'mitra_id' => $locked->mitra_id,
                'tuk_id' => $locked->tuk_id,
                'assessor_recommendation' => $locked->assessor_recommendation?->value,
                'decision_number' => $this->numbers->generate(),
                'decision_status' => CertificationDecisionStatus::Draft,
                'decision_notes' => $data['decision_notes'] ?? $locked->decision_notes,
                'decision_reason' => null,
                'notes' => $data['notes'] ?? $locked->notes,
                'version_number' => $versionNumber,
                'is_current' => true,
                'supersedes_decision_id' => $locked->getKey(),
                'created_by' => $actor->getKey(),
                'updated_by' => $actor->getKey(),
                'metadata' => [
                    'correction_of' => $locked->getKey(),
                    'correction_of_version' => $oldVersion,
                    'correction_reason' => $reason,
                ],
            ]);

            $locked->forceFill([
                'superseded_by_decision_id' => $replacement->getKey(),
                'updated_by' => $actor->getKey(),
            ])->save();

            $this->histories->record(
                $locked,
                'superseded',
                $oldStatus,
                $oldStatus,
                $reason,
                $actor,
                ['superseded_by_decision_id' => $replacement->getKey(), 'new_version' => $versionNumber],
            );

            $this->histories->record(
                $replacement,
                'correction_created',
                null,
                CertificationDecisionStatus::Draft,
                $reason,
                $actor,
                [
                    'supersedes_decision_id' => $locked->getKey(),
                    'supersedes_version' => $oldVersion,
                    'correction_reason' => $reason,
                ],
            );

            $this->audit->record(
                $actor,
                'certification_decision.corrected',
                $locked,
                ['is_current' => true, 'version_number' => $oldVersion],
                [
                    'is_current' => false,
                    'superseded_by_decision_id' => $replacement->getKey(),
                    'new_decision_number' => $replacement->decision_number,
                    'reason' => $reason,
                ],
                'Membuat versi koreksi keputusan sertifikasi.',
                $request,
            );

            return $replacement->refresh();
        });
    }

    /**
     * Mencatat pembuatan dokumen PDF. Kolom dokumen hanya diperbarui bila
     * keputusan belum final (aturan immutability); riwayat dan audit selalu
     * dicatat.
     */
    public function recordDocumentGeneration(
        CertificationDecision $decision,
        string $hash,
        User $actor,
        Request $request,
    ): CertificationDecision {
        return DB::transaction(function () use ($decision, $hash, $actor, $request): CertificationDecision {
            $locked = CertificationDecision::query()->whereKey($decision->getKey())->lockForUpdate()->firstOrFail();
            $templateVersion = (string) config('sim_serti.certification_decision_pdf_template_version', '1.0');

            if (! $locked->isFinal()) {
                $locked->forceFill([
                    'document_hash' => $hash,
                    'document_generated_at' => now(),
                    'document_template_version' => $templateVersion,
                    'updated_by' => $actor->getKey(),
                ])->save();
            }

            $this->histories->record(
                $locked,
                'document_generated',
                $locked->decision_status,
                $locked->decision_status,
                'Dokumen keputusan sertifikasi dibuat (template internal DRAFT).',
                $actor,
                [
                    'document_hash' => $hash,
                    'template_version' => $templateVersion,
                    'final_immutable' => $locked->isFinal(),
                ],
            );

            $this->audit->record(
                $actor,
                'certification_decision.document_generated',
                $locked,
                null,
                ['document_hash' => $hash, 'template_version' => $templateVersion],
                'Membuat dokumen keputusan sertifikasi.',
                $request,
            );

            return $locked->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function storeAttachment(
        CertificationDecision $decision,
        UploadedFile $file,
        User $actor,
        Request $request,
        array $data = [],
    ): FileAttachment {
        return DB::transaction(function () use ($decision, $file, $actor, $request, $data): FileAttachment {
            $maxKb = (int) config('sim_serti.certification_decision_attachment_max_kb', 5120);

            if ((int) ceil($file->getSize() / 1024) > $maxKb) {
                throw ValidationException::withMessages([
                    'file' => 'Ukuran lampiran maksimal '.$maxKb.' KB.',
                ]);
            }

            $path = $file->store('certification-decisions/'.$decision->getKey().'/attachments', 'local');
            $checksum = hash_file('sha256', $file->getRealPath());

            $attachment = FileAttachment::create([
                'attachable_type' => $decision->getMorphClass(),
                'attachable_id' => $decision->getKey(),
                'category' => 'decision_support',
                'disk' => 'local',
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'size' => (int) $file->getSize(),
                'checksum' => $checksum,
                'is_private' => true,
                'uploaded_by' => $actor->getKey(),
                'metadata' => [
                    'title' => $data['title'] ?? null,
                    'notes' => $data['notes'] ?? null,
                ],
            ]);

            $this->histories->record(
                $decision,
                'attachment_uploaded',
                $decision->decision_status,
                $decision->decision_status,
                'Lampiran pendukung ditambahkan: '.$attachment->original_name.'.',
                $actor,
                [
                    'attachment_id' => $attachment->getKey(),
                    'original_name' => $attachment->original_name,
                    'size' => $attachment->size,
                    'checksum' => $checksum,
                ],
            );

            $this->audit->record(
                $actor,
                'certification_decision.attachment_uploaded',
                $decision,
                null,
                [
                    'attachment_id' => $attachment->getKey(),
                    'original_name' => $attachment->original_name,
                    'checksum' => $checksum,
                ],
                'Menambahkan lampiran keputusan sertifikasi.',
                $request,
            );

            return $attachment;
        });
    }

    public function deleteAttachment(
        CertificationDecision $decision,
        FileAttachment $attachment,
        User $actor,
        Request $request,
    ): void {
        if ((int) $attachment->attachable_id !== (int) $decision->getKey()
            || $attachment->attachable_type !== $decision->getMorphClass()) {
            throw ValidationException::withMessages([
                'attachment' => 'Lampiran tidak termasuk pada keputusan ini.',
            ]);
        }

        DB::transaction(function () use ($decision, $attachment, $actor, $request): void {
            $meta = [
                'attachment_id' => $attachment->getKey(),
                'original_name' => $attachment->original_name,
                'checksum' => $attachment->checksum,
            ];
            $disk = $attachment->disk ?: 'local';
            $path = $attachment->path;

            $attachment->delete();

            if ($path) {
                Storage::disk($disk)->delete($path);
            }

            $this->histories->record(
                $decision,
                'attachment_deleted',
                $decision->decision_status,
                $decision->decision_status,
                'Lampiran pendukung dihapus: '.($meta['original_name'] ?? '-').'.',
                $actor,
                $meta,
            );

            $this->audit->record(
                $actor,
                'certification_decision.attachment_deleted',
                $decision,
                $meta,
                null,
                'Menghapus lampiran keputusan sertifikasi.',
                $request,
            );
        });
    }

    private function assertEligibleDecider(User $decider, string $field): void
    {
        if (! $decider->is_active) {
            throw ValidationException::withMessages([
                $field => 'Pengambil keputusan harus pengguna aktif.',
            ]);
        }

        $roles = (array) config('sim_serti.certification_decision_decider_roles', ['direktur']);

        if (! $decider->hasAnyRole($roles)) {
            throw ValidationException::withMessages([
                $field => 'Pengguna tidak memiliki role pengambil keputusan yang diizinkan.',
            ]);
        }

        if (! $decider->can('certification-decision.decide')) {
            throw ValidationException::withMessages([
                $field => 'Pengguna tidak memiliki izin menetapkan keputusan sertifikasi.',
            ]);
        }
    }

    private function assertEligibleApprover(User $approver): void
    {
        if (! $approver->is_active) {
            throw ValidationException::withMessages([
                'approval' => 'Penyetuju harus pengguna aktif.',
            ]);
        }

        $roles = (array) config('sim_serti.certification_decision_reviewer_roles', ['direktur', 'superadmin']);

        if (! $approver->hasAnyRole($roles)) {
            throw ValidationException::withMessages([
                'approval' => 'Pengguna tidak memiliki role penyetuju yang diizinkan.',
            ]);
        }

        if (! $approver->can('certification-decision.review')) {
            throw ValidationException::withMessages([
                'approval' => 'Pengguna tidak memiliki izin review keputusan sertifikasi.',
            ]);
        }
    }

    private function assertIndependent(
        CertificationDecision $decision,
        User $candidate,
        string $field,
        bool $force = false,
        bool $againstDecider = false,
    ): void {
        if (! $force && ! (bool) config('sim_serti.certification_decision_require_independent_decider', true)) {
            return;
        }

        $decision->loadMissing(['registration.applicant', 'assessmentExecution']);

        $conflictUserIds = collect([
            $decision->created_by,
            $decision->registration?->applicant?->user_id,
        ])->filter()->map(fn ($id): int => (int) $id);

        if ($againstDecider && $decision->assigned_decider_id) {
            $conflictUserIds->push((int) $decision->assigned_decider_id);
        }

        $assessorIds = collect();
        $execution = $decision->assessmentExecution;

        if ($execution) {
            $assessorIds = $assessorIds
                ->merge([$execution->assessor_id, $execution->lead_assessor_id])
                ->merge($execution->executionAssessors()->pluck('assessor_id'));

            if ($execution->assessment_schedule_id) {
                $assessorIds = $assessorIds->merge(
                    $execution->schedule?->scheduleAssessors()->pluck('assessor_id') ?? collect()
                );
            }
        }

        $assessorIds = $assessorIds->filter()->unique()->values();

        if ($assessorIds->isNotEmpty()) {
            $conflictUserIds = $conflictUserIds->merge(
                Assessor::query()
                    ->whereIn('id', $assessorIds->all())
                    ->whereNotNull('user_id')
                    ->pluck('user_id')
            );
        }

        if ($conflictUserIds->contains((int) $candidate->getKey())) {
            $message = $againstDecider
                ? 'Penyetuju harus independen dari pembuat draf, pengambil keputusan, asesi, dan asesor yang ditugaskan.'
                : 'Pengambil keputusan harus independen dari pembuat draf, asesi, dan asesor yang ditugaskan.';

            throw ValidationException::withMessages([$field => $message]);
        }
    }
}
