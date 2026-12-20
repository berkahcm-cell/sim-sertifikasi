<?php

namespace App\Modules\Applicants\Services;

use App\Enums\Apl02Status;
use App\Enums\CertificateStatus;
use App\Enums\FormStatus;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Certification\Models\Certificate;
use App\Modules\PaymentManagement\Models\Payment;
use App\Modules\Registration\Models\Registration;

/**
 * Riwayat sertifikasi diagregasi langsung dari modul terkait (pendaftaran,
 * APL-01/02, jadwal, asesmen, rekomendasi, keputusan, sertifikat, pembayaran).
 * Tidak ada salinan data transaksi pada tabel asesi.
 */
class ApplicantHistoryService
{
    /**
     * @return array{registrations: list<array<string, mixed>>, timeline: list<array<string, mixed>>, certificates: list<array<string, mixed>>}
     */
    public function for(Applicant $applicant): array
    {
        $registrations = $applicant->registrations()
            ->with([
                'scheme:id,name,code',
                'mitra:id,name',
                'tuk:id,name',
                'apl01Form',
                'apl02Form',
                'scheduleApplicants.schedule',
                'payments',
                'latestDecision',
                'certificates',
                'assessments' => fn ($query) => $query->with(['assessor:id,name', 'recommendation', 'results']),
            ])
            ->orderByDesc('registered_at')
            ->orderByDesc('id')
            ->get();

        $items = [];
        $timeline = [];
        $certificates = [];

        foreach ($registrations as $registration) {
            $apl01 = $registration->apl01Form;
            $apl02 = $registration->apl02Form;
            $decision = $registration->latestDecision;
            $payment = $registration->payments->sortByDesc('id')->first();
            $scheduleApplicant = $registration->scheduleApplicants->sortByDesc('id')->first();
            $schedule = $scheduleApplicant?->schedule;
            $assessment = $registration->assessments->sortByDesc('id')->first();
            $result = $assessment?->results?->sortByDesc('id')->first();
            $recommendation = $assessment?->recommendation;

            $certificateRows = [];

            foreach ($registration->certificates as $certificate) {
                $effective = $this->effectiveCertificate($certificate);
                $row = [
                    'id' => $certificate->getKey(),
                    'certificate_number' => $certificate->certificate_number,
                    'status' => $certificate->status?->label() ?? (string) $certificate->status,
                    'effective_status' => $effective['status'],
                    'effective_label' => $effective['label'],
                    'issued_at' => $certificate->issued_at?->format('Y-m-d H:i'),
                    'valid_until' => $certificate->valid_until?->format('Y-m-d'),
                    'revoked_at' => $certificate->revoked_at?->format('Y-m-d H:i'),
                ];

                $certificateRows[] = $row;
                $certificates[] = $row + [
                    'registration_number' => $registration->registration_number,
                    'scheme_name' => $registration->scheme?->name,
                ];

                $timeline[] = [
                    'date' => $certificate->issued_at,
                    'label' => 'Sertifikat '.$certificate->certificate_number.' ('.$effective['label'].')',
                    'type' => 'certificate',
                ];
            }

            $items[] = [
                'registration_id' => $registration->getKey(),
                'registration_number' => $registration->registration_number,
                'scheme' => $registration->scheme?->name,
                'scheme_code' => $registration->scheme?->code,
                'mitra' => $registration->mitra?->name,
                'tuk' => $registration->tuk?->name,
                'status' => $registration->status?->label() ?? (string) $registration->status,
                'registered_at' => $registration->registered_at?->format('Y-m-d H:i'),
                'apl01_status' => $apl01?->status instanceof FormStatus ? $apl01->status->label() : ($apl01?->status ? (string) $apl01->status : null),
                'apl01_number' => $apl01?->form_number,
                'apl02_status' => $apl02?->status instanceof Apl02Status ? $apl02->status->label() : ($apl02?->status ? (string) $apl02->status : null),
                'schedule_date' => $schedule?->assessment_date?->format('Y-m-d'),
                'schedule_status' => $schedule?->status?->label() ?? ($schedule?->status ? (string) $schedule->status : null),
                'assessment_status' => $assessment?->status?->label() ?? ($assessment?->status ? (string) $assessment->status : null),
                'assessment_result' => $result?->result_status?->label() ?? ($result?->result?->label() ?? null),
                'recommendation' => $recommendation?->recommendation?->label() ?? ($result?->assessor_recommendation?->label() ?? null),
                'decision_number' => $decision?->decision_number,
                'decision_status' => $decision?->status?->label() ?? ($decision?->status ? (string) $decision->status : null),
                'decision_at' => $decision?->decided_at?->format('Y-m-d H:i'),
                'payment_status' => $payment instanceof Payment ? $payment->status?->label() : null,
                'payment_invoice' => $payment?->invoice_number,
                'certificates' => $certificateRows,
                'latest_certificate_effective' => $certificateRows[0]['effective_label'] ?? null,
            ];

            $timeline = array_merge($timeline, $this->registrationTimeline($registration, $apl01, $apl02, $schedule, $assessment, $result, $recommendation, $decision, $payment));
        }

        usort($timeline, static function (array $a, array $b): int {
            $left = $a['date']?->getTimestamp() ?? 0;
            $right = $b['date']?->getTimestamp() ?? 0;

            return $right <=> $left;
        });

        return [
            'registrations' => $items,
            'timeline' => array_map(static fn (array $item): array => [
                'date' => $item['date']?->format('Y-m-d H:i'),
                'label' => $item['label'],
                'type' => $item['type'],
            ], $timeline),
            'certificates' => $certificates,
        ];
    }

    /**
     * @return array{status: string, label: string}
     */
    public function effectiveCertificate(Certificate $certificate): array
    {
        $metadata = (array) ($certificate->metadata ?? []);

        if ($certificate->revoked_at || $certificate->status === CertificateStatus::Revoked) {
            return ['status' => 'revoked', 'label' => 'Dicabut'];
        }

        if ($certificate->status === CertificateStatus::Suspended) {
            return ['status' => 'suspended', 'label' => 'Ditangguhkan'];
        }

        $replaced = $certificate->status === CertificateStatus::Replaced
            || ($metadata['is_superseded'] ?? false)
            || ! empty($metadata['superseded_by'])
            || ! empty($metadata['replaced_by'])
            || ! empty($metadata['replacement_certificate_id'])
            || ! empty($metadata['replaced_at']);

        if ($replaced) {
            return ['status' => 'replaced', 'label' => 'Digantikan'];
        }

        if ($certificate->status === CertificateStatus::Expired
            || ($certificate->valid_until && $certificate->valid_until->isPast())) {
            return ['status' => 'expired', 'label' => 'Kedaluwarsa'];
        }

        if ($certificate->status === CertificateStatus::NotIssued) {
            return ['status' => 'not_issued', 'label' => 'Belum Diterbitkan'];
        }

        if ($certificate->status === CertificateStatus::Issued) {
            return ['status' => 'issued', 'label' => 'Diterbitkan'];
        }

        return ['status' => 'active', 'label' => 'Aktif'];
    }

    /**
     * @return list<array{date: mixed, label: string, type: string}>
     */
    private function registrationTimeline(
        Registration $registration,
        mixed $apl01,
        mixed $apl02,
        mixed $schedule,
        ?Assessment $assessment,
        mixed $result,
        mixed $recommendation,
        mixed $decision,
        mixed $payment,
    ): array {
        $items = [];

        $push = static function ($date, string $label, string $type) use (&$items): void {
            if ($date) {
                $items[] = ['date' => $date, 'label' => $label, 'type' => $type];
            }
        };

        $push($registration->registered_at ?? $registration->created_at, 'Pendaftaran '.($registration->registration_number ?: '#'.$registration->getKey()), 'registration');
        $push($registration->submitted_at, 'Pendaftaran dikirim', 'registration');
        $push($registration->verified_at, 'Pendaftaran diverifikasi', 'registration');
        $push($apl01?->submitted_at, 'APL-01 dikirim', 'apl01');
        $push($apl02?->submitted_at, 'APL-02 dikirim', 'apl02');
        $push($schedule?->assessment_date, 'Jadwal asesmen '.($schedule?->schedule_number ?? ''), 'schedule');
        $push($assessment?->created_at, 'Pelaksanaan asesmen', 'assessment');
        $push($result?->submitted_at ?? $result?->created_at, 'Hasil asesmen tersedia', 'assessment_result');
        $push($recommendation?->submitted_at, 'Rekomendasi asesor', 'recommendation');
        $push($decision?->decided_at ?? $decision?->created_at, 'Keputusan sertifikasi '.($decision?->decision_number ?? ''), 'decision');
        $push($payment?->paid_at ?? $payment?->created_at, 'Pembayaran '.($payment?->invoice_number ?? ''), 'payment');

        return $items;
    }
}
