<?php

namespace App\Modules\CertificationDecisions\Services;

use App\Modules\Assessment\Models\AssessmentResult;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\Registration\Models\Registration;

/**
 * Jembatan query dari keputusan sertifikasi ke modul penerbitan sertifikat
 * (Sprint 20). Modul ini tidak membuat sertifikat; ia hanya mengembalikan data
 * bila terdapat keputusan final `competent` yang sedang aktif.
 */
class CertificateIssuanceQueryService
{
    public function currentDecisionFor(Registration|int $registration): ?CertificationDecision
    {
        $registrationId = $registration instanceof Registration ? $registration->getKey() : $registration;

        return CertificationDecision::query()
            ->finalCompetent()
            ->where('registration_id', $registrationId)
            ->with([
                'applicant',
                'scheme',
                'schemeVersion',
                'mitra',
                'tuk',
                'assessmentResult',
                'decider',
            ])
            ->first();
    }

    /**
     * @return array{
     *     applicant: mixed,
     *     registration: Registration,
     *     scheme: mixed,
     *     scheme_version: mixed,
     *     mitra: mixed,
     *     tuk: mixed,
     *     assessment_result: AssessmentResult|null,
     *     recommendation: string|null,
     *     decision: CertificationDecision,
     *     decider: mixed,
     *     decided_at: mixed
     * }|null
     */
    public function forRegistration(Registration|int $registration): ?array
    {
        $registration = $registration instanceof Registration
            ? $registration->loadMissing(['applicant', 'scheme', 'schemeVersion', 'mitra', 'tuk'])
            : Registration::query()->with(['applicant', 'scheme', 'schemeVersion', 'mitra', 'tuk'])->find($registration);

        if (! $registration instanceof Registration) {
            return null;
        }

        $decision = $this->currentDecisionFor($registration);

        if (! $decision) {
            return null;
        }

        $result = $decision->assessmentResult;

        return [
            'applicant' => $decision->applicant ?? $registration->applicant,
            'registration' => $registration,
            'scheme' => $decision->scheme ?? $registration->scheme,
            'scheme_version' => $decision->schemeVersion ?? $registration->schemeVersion,
            'mitra' => $decision->mitra ?? $registration->mitra,
            'tuk' => $decision->tuk ?? $registration->tuk,
            'assessment_result' => $result,
            'recommendation' => $result?->assessor_recommendation?->value,
            'decision' => $decision,
            'decider' => $decision->decider,
            'decided_at' => $decision->decided_at,
        ];
    }

    /**
     * Data hasil asesmen pendaftaran (tanpa syarat keputusan), bila diperlukan
     * modul berikutnya untuk verifikasi ulang.
     */
    public function latestResultFor(Registration $registration): ?AssessmentResult
    {
        return AssessmentResult::query()
            ->where('registration_id', $registration->getKey())
            ->orderByDesc('id')
            ->first();
    }
}
