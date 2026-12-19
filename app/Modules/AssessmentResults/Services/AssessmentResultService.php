<?php

namespace App\Modules\AssessmentResults\Services;

use App\Enums\AssessmentResultReviewStatus;
use App\Enums\AssessmentResultStatus;
use App\Enums\AssessorRecommendationStatus;
use App\Enums\CompetencyResult;
use App\Models\User;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Modules\AssessmentResults\Models\AssessmentResultDetail;
use App\Modules\AssessmentResults\Models\AssessmentResultReview;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\SchemeManagement\Models\CompetencyUnit;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Service layer laporan hasil asesmen K/BK (Sprint 18).
 *
 * Semua perpindahan status dilakukan dalam transaksi dan dicatat pada
 * `assessment_result_histories`. Modul ini tidak membuat keputusan
 * sertifikasi maupun sertifikat.
 */
class AssessmentResultService
{
    public function __construct(
        private readonly ResultNumberGenerator $numbers,
        private readonly ResultCompletenessService $completeness,
        private readonly ResultHistoryRecorder $histories,
        private readonly AuditLogService $audit,
        private readonly NotificationService $platformNotifications,
    ) {}

    /**
     * Membuat atau mengambil header laporan untuk satu pelaksanaan asesmen.
     * Idempoten dan aman terhadap request bersamaan berkat unique index pada
     * `assessment_execution_id` serta lock baris pelaksanaan.
     */
    public function ensureFor(Assessment $execution, User $actor, Request $request): AssessmentResult
    {
        $existing = $this->findFor($execution);

        if ($existing) {
            return $existing;
        }

        try {
            return DB::transaction(function () use ($execution, $actor, $request): AssessmentResult {
                $locked = Assessment::query()->whereKey($execution->getKey())->lockForUpdate()->firstOrFail();

                $current = AssessmentResult::query()
                    ->where('assessment_execution_id', $locked->getKey())
                    ->first();

                if ($current) {
                    return $current;
                }

                $locked->loadMissing(['registration', 'scheme', 'schemeVersion', 'leadAssessor']);

                $result = AssessmentResult::create([
                    'assessment_id' => $locked->getKey(),
                    'assessment_execution_id' => $locked->getKey(),
                    'result_number' => $this->numbers->generate(),
                    'registration_id' => $locked->registration_id,
                    'scheme_id' => $locked->scheme_id,
                    'scheme_version_id' => $locked->scheme_version_id,
                    'lead_assessor_id' => $locked->lead_assessor_id ?? $locked->assessor_id,
                    'result_status' => AssessmentResultStatus::Draft,
                    'assessor_recommendation' => AssessorRecommendationStatus::Pending,
                    'version_number' => 1,
                    'result' => CompetencyResult::NotAssessed,
                    'created_by' => $actor->getKey(),
                    'updated_by' => $actor->getKey(),
                ]);

                $this->seedDetails($result, $locked);

                $this->histories->record(
                    $result,
                    'created',
                    null,
                    $result->result_status->value,
                    null,
                    $result->assessor_recommendation->value,
                    'Laporan hasil asesmen dibuat dari pelaksanaan '.$locked->execution_number.'.',
                    $actor,
                );

                $this->audit->record(
                    $actor,
                    'assessment_result.created',
                    $result,
                    null,
                    ['result_number' => $result->result_number, 'assessment_execution_id' => $locked->getKey()],
                    'Membuat laporan hasil asesmen.',
                    $request,
                );

                return $result;
            });
        } catch (QueryException $exception) {
            // Request lain lebih dulu membuat header; ambil baris yang menang.
            $current = $this->findFor($execution);

            if ($current) {
                return $current;
            }

            throw $exception;
        }
    }

    public function findFor(Assessment $execution): ?AssessmentResult
    {
        return AssessmentResult::query()
            ->where('assessment_execution_id', $execution->getKey())
            ->first();
    }

    /**
     * Menyimpan penilaian K/BK per KUK.
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function saveDetails(AssessmentResult $result, array $rows, User $actor, Request $request): AssessmentResult
    {
        $this->assertEditable($result);

        $assessorId = $actor->assessor?->getKey();

        return DB::transaction(function () use ($result, $rows, $actor, $assessorId, $request): AssessmentResult {
            $locked = AssessmentResult::query()->whereKey($result->getKey())->lockForUpdate()->firstOrFail();
            $this->assertEditable($locked);

            $changed = [];

            foreach ($rows as $row) {
                $detail = AssessmentResultDetail::query()
                    ->whereKey($row['detail_id'] ?? null)
                    ->where('assessment_result_id', $locked->getKey())
                    ->first();

                if (! $detail) {
                    throw ValidationException::withMessages([
                        'details' => 'Rincian KUK tidak ditemukan pada laporan ini.',
                    ]);
                }

                $newResult = CompetencyResult::from($row['result']);
                $justification = trim((string) ($row['justification'] ?? ''));

                if ($newResult->isAssessed() && mb_strlen($justification) < 10) {
                    throw ValidationException::withMessages([
                        'details' => 'Justifikasi untuk '.($detail->performanceCriterion?->code ?? 'KUK').' minimal 10 karakter.',
                    ]);
                }

                $old = [
                    'result' => $detail->result->value,
                    'justification' => $detail->justification,
                    'evidence_summary' => $detail->evidence_summary,
                    'assessor_notes' => $detail->assessor_notes,
                    'assessment_method' => $detail->assessment_method,
                ];

                $detail->fill([
                    'result' => $newResult,
                    'justification' => $newResult->isAssessed() ? $justification : null,
                    'evidence_summary' => $row['evidence_summary'] ?? $detail->evidence_summary,
                    'assessor_notes' => $row['assessor_notes'] ?? $detail->assessor_notes,
                    'assessment_method' => $row['assessment_method'] ?? $detail->assessment_method,
                    'assessed_by' => $newResult->isAssessed() ? $assessorId : $detail->assessed_by,
                    'assessed_at' => $newResult->isAssessed() ? now() : $detail->assessed_at,
                ])->save();

                $new = [
                    'result' => $detail->result->value,
                    'justification' => $detail->justification,
                    'evidence_summary' => $detail->evidence_summary,
                    'assessor_notes' => $detail->assessor_notes,
                    'assessment_method' => $detail->assessment_method,
                ];

                if ($old !== $new) {
                    $changed[] = [
                        'detail_id' => $detail->getKey(),
                        'performance_criteria_id' => $detail->performance_criteria_id,
                        'old' => $old,
                        'new' => $new,
                    ];
                }
            }

            $oldStatus = $locked->result_status->value;

            if ($locked->result_status === AssessmentResultStatus::Draft) {
                $locked->forceFill(['result_status' => AssessmentResultStatus::InProgress])->save();
            }

            $locked->forceFill(['updated_by' => $actor->getKey()])->save();

            $this->histories->record(
                $locked,
                'details_saved',
                $oldStatus,
                $locked->result_status->value,
                $locked->assessor_recommendation->value,
                $locked->assessor_recommendation->value,
                'Penilaian K/BK disimpan ('.count($changed).' perubahan).',
                $actor,
                ['changes' => $changed],
            );

            $this->audit->record(
                $actor,
                'assessment_result.details_saved',
                $locked,
                null,
                ['changes' => count($changed)],
                'Menyimpan penilaian K/BK.',
                $request,
            );

            return $locked->refresh();
        });
    }

    /**
     * @param  array<int, int>  $detailIds
     */
    public function linkEvidence(
        AssessmentResult $result,
        array $detailIds,
        int $evidenceId,
        ?string $relevanceNotes,
        User $actor,
        Request $request,
    ): void {
        $this->assertEditable($result);

        DB::transaction(function () use ($result, $detailIds, $evidenceId, $relevanceNotes, $actor, $request): void {
            $locked = AssessmentResult::query()->whereKey($result->getKey())->lockForUpdate()->firstOrFail();
            $this->assertEditable($locked);

            $evidence = $locked->execution?->evidences()->whereKey($evidenceId)->first();

            if (! $evidence) {
                throw ValidationException::withMessages([
                    'assessment_evidence_id' => 'Bukti asesmen tidak berasal dari pelaksanaan asesmen ini.',
                ]);
            }

            $details = $locked->details()->whereIn('id', $detailIds)->get();

            if ($details->count() !== count(array_unique($detailIds))) {
                throw ValidationException::withMessages([
                    'detail_ids' => 'Sebagian rincian KUK tidak ditemukan pada laporan ini.',
                ]);
            }

            foreach ($details as $detail) {
                $link = $detail->evidences()->firstOrCreate(
                    ['assessment_evidence_id' => $evidence->getKey()],
                    ['relevance_notes' => $relevanceNotes, 'created_by' => $actor->getKey()],
                );

                if ($link->wasRecentlyCreated) {
                    $this->histories->record(
                        $locked,
                        'evidence_linked',
                        $locked->result_status->value,
                        $locked->result_status->value,
                        $locked->assessor_recommendation->value,
                        $locked->assessor_recommendation->value,
                        'Bukti '.$evidence->evidence_number.' dikaitkan dengan KUK.',
                        $actor,
                        [
                            'detail_id' => $detail->getKey(),
                            'assessment_evidence_id' => $evidence->getKey(),
                            'relevance_notes' => $relevanceNotes,
                        ],
                    );
                }
            }

            $locked->forceFill(['updated_by' => $actor->getKey()])->save();

            $this->audit->record(
                $actor,
                'assessment_result.evidence_linked',
                $locked,
                null,
                ['assessment_evidence_id' => $evidence->getKey(), 'detail_ids' => $detailIds],
                'Mengaitkan bukti asesmen dengan penilaian KUK.',
                $request,
            );
        });
    }

    public function unlinkEvidence(
        AssessmentResult $result,
        int $detailId,
        int $evidenceId,
        User $actor,
        Request $request,
    ): void {
        $this->assertEditable($result);

        DB::transaction(function () use ($result, $detailId, $evidenceId, $actor, $request): void {
            $locked = AssessmentResult::query()->whereKey($result->getKey())->lockForUpdate()->firstOrFail();
            $this->assertEditable($locked);

            $detail = $locked->details()->whereKey($detailId)->firstOrFail();
            $detail->evidences()->where('assessment_evidence_id', $evidenceId)->delete();

            $this->histories->record(
                $locked,
                'evidence_unlinked',
                $locked->result_status->value,
                $locked->result_status->value,
                $locked->assessor_recommendation->value,
                $locked->assessor_recommendation->value,
                'Kaitan bukti asesmen dilepas.',
                $actor,
                ['detail_id' => $detailId, 'assessment_evidence_id' => $evidenceId],
            );

            $this->audit->record($actor, 'assessment_result.evidence_unlinked', $locked, ['assessment_evidence_id' => $evidenceId], null, 'Melepas kaitan bukti asesmen.', $request);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function submitRecommendation(AssessmentResult $result, array $data, User $actor, Request $request): AssessmentResult
    {
        $this->assertEditable($result);

        $check = $this->completeness->evaluate($result->refresh(), includeHeader: false);

        if (! $check['ready']) {
            throw ValidationException::withMessages([
                'recommendation' => $check['reasons'],
            ]);
        }

        $recommendation = AssessorRecommendationStatus::from((string) $data['recommendation']);
        $this->assertConsistentRecommendation($recommendation, $check);

        return DB::transaction(function () use ($result, $data, $recommendation, $actor, $request): AssessmentResult {
            $locked = AssessmentResult::query()->whereKey($result->getKey())->lockForUpdate()->firstOrFail();
            $this->assertEditable($locked);

            // Periksa ulang di dalam lock agar perubahan detail bersamaan tidak
            // lolos dari validasi kelengkapan dan konsistensi rekomendasi.
            $check = $this->completeness->evaluate($locked, includeHeader: false);

            if (! $check['ready']) {
                throw ValidationException::withMessages([
                    'recommendation' => $check['reasons'],
                ]);
            }

            $this->assertConsistentRecommendation($recommendation, $check);

            $oldStatus = $locked->result_status->value;
            $oldRecommendation = $locked->assessor_recommendation->value;
            $wasReturned = $locked->result_status === AssessmentResultStatus::Returned;

            $newStatus = $wasReturned ? AssessmentResultStatus::Resubmitted : AssessmentResultStatus::Submitted;

            $locked->forceFill([
                'assessor_recommendation' => $recommendation,
                'recommendation_notes' => $data['justification'],
                'special_notes' => $data['special_notes'] ?? null,
                'summary' => $data['summary'],
                'result_status' => $newStatus,
                'submitted_at' => now(),
                'returned_at' => $wasReturned ? $locked->returned_at : null,
                'version_number' => $wasReturned ? ((int) $locked->version_number) + 1 : max(1, (int) $locked->version_number),
                'updated_by' => $actor->getKey(),
            ])->save();

            $this->histories->record(
                $locked,
                $wasReturned ? 'resubmitted' : 'submitted',
                $oldStatus,
                $locked->result_status->value,
                $oldRecommendation,
                $locked->assessor_recommendation->value,
                $wasReturned ? 'Laporan hasil asesmen diperbaiki dan diajukan kembali.' : 'Laporan hasil asesmen diajukan.',
                $actor,
                [
                    'summary' => $locked->summary,
                    'recommendation_notes' => $locked->recommendation_notes,
                    'special_notes' => $data['special_notes'] ?? null,
                    'version_number' => $locked->version_number,
                    'completeness' => $check,
                    'details' => $this->detailSnapshot($locked),
                ],
            );

            $this->audit->record(
                $actor,
                $wasReturned ? 'assessment_result.resubmitted' : 'assessment_result.submitted',
                $locked,
                ['status' => $oldStatus, 'recommendation' => $oldRecommendation],
                ['status' => $locked->result_status->value, 'recommendation' => $locked->assessor_recommendation->value],
                'Mengajukan laporan hasil asesmen.',
                $request,
            );

            $fresh = $locked->refresh();
            $this->platformNotifications->assessmentResultSubmitted($fresh);

            return $fresh;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function acceptReview(AssessmentResult $result, array $data, User $actor, Request $request): AssessmentResult
    {
        $this->assertAwaitingReview($result);

        return DB::transaction(function () use ($result, $data, $actor, $request): AssessmentResult {
            $locked = AssessmentResult::query()->whereKey($result->getKey())->lockForUpdate()->firstOrFail();
            $this->assertAwaitingReview($locked);

            $oldStatus = $locked->result_status->value;

            $locked->forceFill([
                'result_status' => AssessmentResultStatus::Reviewed,
                'reviewed_at' => now(),
            ])->save();

            AssessmentResultReview::create([
                'assessment_result_id' => $locked->getKey(),
                'reviewer_id' => $actor->getKey(),
                'review_status' => AssessmentResultReviewStatus::Accepted,
                'review_notes' => $data['review_notes'] ?? null,
                'reviewed_at' => now(),
            ]);

            $this->histories->record(
                $locked,
                'reviewed',
                $oldStatus,
                $locked->result_status->value,
                $locked->assessor_recommendation->value,
                $locked->assessor_recommendation->value,
                'Laporan hasil asesmen diterima secara administratif.',
                $actor,
                ['review_notes' => $data['review_notes'] ?? null],
            );

            $this->audit->record($actor, 'assessment_result.reviewed', $locked, ['status' => $oldStatus], ['status' => $locked->result_status->value], 'Menerima laporan hasil asesmen secara administratif.', $request);

            return $locked->refresh();
        });
    }

    public function returnForRevision(AssessmentResult $result, string $reason, User $actor, Request $request): AssessmentResult
    {
        $this->assertAwaitingReview($result);

        return DB::transaction(function () use ($result, $reason, $actor, $request): AssessmentResult {
            $locked = AssessmentResult::query()->whereKey($result->getKey())->lockForUpdate()->firstOrFail();
            $this->assertAwaitingReview($locked);

            $oldStatus = $locked->result_status->value;

            $locked->forceFill([
                'result_status' => AssessmentResultStatus::Returned,
                'returned_at' => now(),
                'returned_reason' => $reason,
            ])->save();

            AssessmentResultReview::create([
                'assessment_result_id' => $locked->getKey(),
                'reviewer_id' => $actor->getKey(),
                'review_status' => AssessmentResultReviewStatus::Returned,
                'review_notes' => $reason,
                'reviewed_at' => now(),
            ]);

            $this->histories->record(
                $locked,
                'returned',
                $oldStatus,
                $locked->result_status->value,
                $locked->assessor_recommendation->value,
                $locked->assessor_recommendation->value,
                $reason,
                $actor,
                ['reason' => $reason],
            );

            $this->audit->record($actor, 'assessment_result.returned', $locked, ['status' => $oldStatus], ['status' => $locked->result_status->value, 'reason' => $reason], 'Mengembalikan laporan hasil asesmen.', $request);

            $fresh = $locked->refresh();
            $this->platformNotifications->assessmentResultReturned($fresh, $reason);

            return $fresh;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function close(AssessmentResult $result, array $data, User $actor, Request $request): AssessmentResult
    {
        if ($result->result_status !== AssessmentResultStatus::Reviewed) {
            throw ValidationException::withMessages([
                'status' => 'Hanya laporan yang telah direview dapat ditutup.',
            ]);
        }

        return DB::transaction(function () use ($result, $data, $actor, $request): AssessmentResult {
            $locked = AssessmentResult::query()->whereKey($result->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->result_status !== AssessmentResultStatus::Reviewed) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya laporan yang telah direview dapat ditutup.',
                ]);
            }

            $oldStatus = $locked->result_status->value;

            $locked->forceFill([
                'result_status' => AssessmentResultStatus::Closed,
                'closed_at' => now(),
            ])->save();

            AssessmentResultReview::create([
                'assessment_result_id' => $locked->getKey(),
                'reviewer_id' => $actor->getKey(),
                'review_status' => AssessmentResultReviewStatus::Closed,
                'review_notes' => $data['review_notes'] ?? null,
                'reviewed_at' => now(),
            ]);

            $this->histories->record($locked, 'closed', $oldStatus, $locked->result_status->value, $locked->assessor_recommendation->value, $locked->assessor_recommendation->value, 'Laporan hasil asesmen ditutup.', $actor, ['review_notes' => $data['review_notes'] ?? null]);
            $this->audit->record($actor, 'assessment_result.closed', $locked, ['status' => $oldStatus], ['status' => $locked->result_status->value], 'Menutup laporan hasil asesmen.', $request);

            return $locked->refresh();
        });
    }

    public function recordDocumentGeneration(AssessmentResult $result, string $hash, User $actor, Request $request): AssessmentResult
    {
        $result->forceFill([
            'document_hash' => $hash,
            'document_generated_at' => now(),
            'updated_by' => $actor->getKey(),
        ])->save();

        $this->histories->record(
            $result,
            'document_generated',
            $result->result_status->value,
            $result->result_status->value,
            $result->assessor_recommendation->value,
            $result->assessor_recommendation->value,
            'Dokumen hasil asesmen dibuat (template internal DRAFT).',
            $actor,
            ['document_hash' => $hash, 'template' => 'internal-draft', 'version' => '1.0'],
        );

        $this->audit->record($actor, 'assessment_result.document_generated', $result, null, ['document_hash' => $hash], 'Membuat dokumen hasil asesmen.', $request);

        return $result;
    }

    public function isEditable(AssessmentResult $result): bool
    {
        return $result->result_status?->isAssessorEditable() ?? false;
    }

    public function assertEditable(AssessmentResult $result): void
    {
        if (! $this->isEditable($result)) {
            throw ValidationException::withMessages([
                'status' => 'Laporan hasil asesmen telah dikunci. Ajukan pengembalian untuk melakukan perbaikan.',
            ]);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function detailSnapshot(AssessmentResult $result): array
    {
        return $result->details()
            ->with('performanceCriterion')
            ->get()
            ->map(fn (AssessmentResultDetail $detail): array => [
                'detail_id' => $detail->getKey(),
                'performance_criteria_id' => $detail->performance_criteria_id,
                'criteria_code' => $detail->performanceCriterion?->code,
                'result' => $detail->result->value,
                'justification' => $detail->justification,
                'evidence_summary' => $detail->evidence_summary,
                'assessor_notes' => $detail->assessor_notes,
                'assessment_method' => $detail->assessment_method,
                'assessed_by' => $detail->assessed_by,
                'assessed_at' => $detail->assessed_at?->toIso8601String(),
            ])
            ->all();
    }

    private function assertAwaitingReview(AssessmentResult $result): void
    {
        if (! $result->result_status?->awaitsReview()) {
            throw ValidationException::withMessages([
                'status' => 'Laporan tidak berada pada status yang menunggu pemeriksaan.',
            ]);
        }
    }

    private function consistencyRequired(): bool
    {
        return (bool) config('sim_serti.assessment_result_require_consistent_recommendation', true);
    }

    /**
     * @param  array{not_yet_competent: int}  $check
     */
    private function assertConsistentRecommendation(AssessorRecommendationStatus $recommendation, array $check): void
    {
        if (! $this->consistencyRequired()) {
            return;
        }

        if ($recommendation === AssessorRecommendationStatus::Competent && $check['not_yet_competent'] > 0) {
            throw ValidationException::withMessages([
                'recommendation' => 'Rekomendasi Kompeten tidak konsisten karena masih ada KUK Belum Kompeten.',
            ]);
        }

        if ($recommendation === AssessorRecommendationStatus::NotYetCompetent && $check['not_yet_competent'] === 0) {
            throw ValidationException::withMessages([
                'recommendation' => 'Rekomendasi Belum Kompeten harus didukung minimal satu KUK Belum Kompeten.',
            ]);
        }
    }

    private function seedDetails(AssessmentResult $result, Assessment $execution): void
    {
        $criteria = $execution->criteria()->get();

        if ($criteria->isNotEmpty()) {
            foreach ($criteria as $criterion) {
                AssessmentResultDetail::firstOrCreate(
                    [
                        'assessment_result_id' => $result->getKey(),
                        'performance_criteria_id' => $criterion->performance_criteria_id,
                    ],
                    [
                        'competency_unit_id' => $criterion->competency_unit_id,
                        'competency_element_id' => $criterion->competency_element_id,
                        'result' => CompetencyResult::NotAssessed,
                    ],
                );
            }

            return;
        }

        // Fallback bila pelaksanaan belum memiliki baris kriteria.
        $units = CompetencyUnit::query()
            ->where('scheme_id', $execution->scheme_id)
            ->with(['elements.performanceCriteria'])
            ->get();

        foreach ($units as $unit) {
            foreach ($unit->elements as $element) {
                foreach ($element->performanceCriteria as $criterion) {
                    AssessmentResultDetail::firstOrCreate(
                        [
                            'assessment_result_id' => $result->getKey(),
                            'performance_criteria_id' => $criterion->getKey(),
                        ],
                        [
                            'competency_unit_id' => $unit->getKey(),
                            'competency_element_id' => $element->getKey(),
                            'result' => CompetencyResult::NotAssessed,
                        ],
                    );
                }
            }
        }
    }
}
