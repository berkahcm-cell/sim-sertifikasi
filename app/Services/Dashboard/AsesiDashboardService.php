<?php

namespace App\Services\Dashboard;

use App\Enums\AssessmentStatus;
use App\Enums\CertificateStatus;
use App\Enums\DecisionStatus;
use App\Enums\DocumentStatus;
use App\Enums\RegistrationStatus;
use App\Models\User;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Registration\Models\Apl01Document;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\AssessmentSchedule;

class AsesiDashboardService extends DashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function data(User $user, DateRange $range): array
    {
        return $this->remember($user, 'asesi', $range, function () use ($user, $range): array {
            $registrations = $this->dataScope->registrations($user);
            $assessments = $this->dataScope->assessments($user);
            $schedules = $this->dataScope->schedules($user);
            $certificates = $this->dataScope->certificates($user);

            $latestRegistration = (clone $registrations)
                ->with(['scheme:id,name', 'tuk:id,name', 'apl01Form', 'apl02Form', 'latestDecision'])
                ->latest('registered_at')
                ->first();
            $latestAssessment = (clone $assessments)
                ->with('schedule:id,scheme_id,assessment_date,start_time,end_time')
                ->latest('created_at')
                ->first();
            $latestSchedule = (clone $schedules)
                ->with(['scheme:id,name', 'tuk:id,name'])
                ->orderByDesc('assessment_date')
                ->first();
            $latestDecision = $latestRegistration?->latestDecision;
            $latestCertificate = (clone $certificates)->latest('issued_at')->first();
            $documents = $latestRegistration
                ? Apl01Document::query()
                    ->where('registration_id', $latestRegistration->getKey())
                    ->where('is_current', true)
                    ->latest('created_at')
                    ->get()
                : collect();

            $documentTotal = $documents->count();
            $documentValid = $documents->filter(fn (Apl01Document $document): bool => $document->status === DocumentStatus::Valid)->count();
            $documentLabel = $documentTotal === 0
                ? 'Belum ada dokumen'
                : ($documentTotal === $documentValid ? 'Lengkap' : 'Belum lengkap');

            $apl01Label = $latestRegistration?->apl01Form?->status?->label() ?? 'Belum diisi';
            $apl02Label = $latestRegistration?->apl02Form?->status?->label() ?? 'Belum diisi';
            $registrationLabel = $latestRegistration?->status?->label() ?? 'Belum mendaftar';
            $assessmentLabel = $latestAssessment?->status?->label() ?? 'Belum tersedia';
            $decisionLabel = $latestDecision?->status?->label() ?? 'Belum tersedia';
            $certificateLabel = $latestCertificate?->status?->label() ?? 'Belum diterbitkan';
            $scheduleLabel = $latestSchedule
                ? $this->date($latestSchedule->assessment_date).' '.substr((string) $latestSchedule->start_time, 0, 5)
                : 'Belum dijadwalkan';

            $registrationHistory = (clone $registrations)
                ->with(['scheme:id,name', 'tuk:id,name'])
                ->latest('registered_at')
                ->limit(8)
                ->get()
                ->map(fn (Registration $registration): array => [
                    'nomor' => $registration->registration_number,
                    'skema' => $registration->scheme?->name ?? '-',
                    'tuk' => $registration->tuk?->name ?? '-',
                    'status' => $this->badge($registration->status),
                    'tanggal' => $this->date($registration->registered_at),
                ])
                ->all();

            $documentRows = $documents
                ->map(fn (Apl01Document $document): array => [
                    'dokumen' => $document->title ?? $document->original_name,
                    'jenis' => $document->document_type,
                    'status' => $this->badge($document->status),
                ])
                ->values()
                ->all();

            if (! $latestRegistration?->apl01Form) {
                array_unshift($documentRows, [
                    'dokumen' => 'Formulir APL-01',
                    'jenis' => 'Formulir',
                    'status' => $this->badge('pending', 'Belum diisi'),
                ]);
            }

            if (! $latestRegistration?->apl02Form) {
                array_unshift($documentRows, [
                    'dokumen' => 'Formulir APL-02',
                    'jenis' => 'Formulir',
                    'status' => $this->badge('pending', 'Belum diisi'),
                ]);
            }

            $scheduleRows = (clone $schedules)
                ->with(['scheme:id,name', 'tuk:id,name'])
                ->orderByDesc('assessment_date')
                ->limit(8)
                ->get()
                ->map(fn (AssessmentSchedule $schedule): array => [
                    'tanggal' => $this->date($schedule->assessment_date),
                    'waktu' => substr((string) $schedule->start_time, 0, 5).' - '.substr((string) $schedule->end_time, 0, 5),
                    'tuk' => $schedule->tuk?->name ?? '-',
                    'skema' => $schedule->scheme?->name ?? '-',
                    'status' => $this->badge($schedule->status),
                ])
                ->all();

            $certificateRows = (clone $certificates)
                ->with(['scheme:id,name'])
                ->latest('issued_at')
                ->limit(8)
                ->get()
                ->map(fn (Certificate $certificate): array => [
                    'nomor' => $certificate->certificate_number,
                    'skema' => $certificate->scheme?->name ?? '-',
                    'status' => $this->badge($certificate->status),
                    'terbit' => $this->date($certificate->issued_at),
                    'berlaku' => $certificate->valid_until ? $this->date($certificate->valid_until) : '-',
                ])
                ->all();

            $progress = [
                $this->progressStep(
                    'Registrasi',
                    $latestRegistration
                        ? ($latestRegistration->status === RegistrationStatus::Draft ? 'current' : 'done')
                        : 'pending',
                    $latestRegistration?->registration_number ?? 'Belum ada pendaftaran',
                    $latestRegistration ? $this->date($latestRegistration->registered_at) : null,
                ),
                $this->progressStep(
                    'Pengisian APL-01',
                    ! $latestRegistration?->apl01Form
                        ? 'pending'
                        : ($latestRegistration->apl01Form->status->isVerified() ? 'done' : 'current'),
                    $apl01Label,
                    $latestRegistration?->apl01Form?->submitted_at ? $this->date($latestRegistration->apl01Form->submitted_at) : null,
                ),
                $this->progressStep(
                    'Verifikasi Administrasi',
                    ! $latestRegistration
                        ? 'pending'
                        : match ($latestRegistration->status) {
                            RegistrationStatus::Verified => 'done',
                            RegistrationStatus::Submitted, RegistrationStatus::UnderReview => 'current',
                            default => 'pending',
                        },
                    $registrationLabel,
                    $latestRegistration?->verified_at ? $this->date($latestRegistration->verified_at) : null,
                ),
                $this->progressStep(
                    'Pengisian APL-02',
                    ! $latestRegistration?->apl02Form
                        ? 'pending'
                        : ($latestRegistration->apl02Form->status->isAccepted() ? 'done' : 'current'),
                    $apl02Label,
                    $latestRegistration?->apl02Form?->submitted_at ? $this->date($latestRegistration->apl02Form->submitted_at) : null,
                ),
                $this->progressStep(
                    'Penjadwalan',
                    $latestSchedule ? 'done' : 'pending',
                    $scheduleLabel,
                    $latestSchedule ? $this->date($latestSchedule->assessment_date) : null,
                ),
                $this->progressStep(
                    'Pelaksanaan Asesmen',
                    ! $latestAssessment
                        ? 'pending'
                        : ($latestAssessment->status === AssessmentStatus::Closed ? 'done' : 'current'),
                    $assessmentLabel,
                    $latestAssessment?->started_at ? $this->dateTime($latestAssessment->started_at) : null,
                ),
                $this->progressStep(
                    'Keputusan Sertifikasi',
                    ! $latestDecision
                        ? 'pending'
                        : (in_array($latestDecision->status, [DecisionStatus::Competent, DecisionStatus::NotYetCompetent], true) ? 'done' : 'current'),
                    $decisionLabel,
                    $latestDecision?->decided_at ? $this->date($latestDecision->decided_at) : null,
                ),
                $this->progressStep(
                    'Penerbitan Sertifikat',
                    $latestCertificate && in_array($latestCertificate->status, [CertificateStatus::Issued, CertificateStatus::Active], true)
                        ? 'done'
                        : ($latestDecision?->status === DecisionStatus::Competent ? 'current' : 'pending'),
                    $certificateLabel,
                    $latestCertificate?->issued_at ? $this->date($latestCertificate->issued_at) : null,
                ),
            ];

            $activities = (clone $registrations)
                ->with('scheme:id,name')
                ->latest('updated_at')
                ->limit(6)
                ->get()
                ->map(fn (Registration $registration): array => [
                    'title' => 'Pendaftaran '.$registration->displayNumber(),
                    'description' => ($registration->scheme?->name ?? 'Skema').' — '.$registration->status->label(),
                    'time' => $this->dateTime($registration->updated_at),
                    'icon' => 'bi-clipboard-plus',
                    'variant' => 'info',
                ])
                ->all();

            $registrationCounts = [
                'total' => (clone $registrations)->count(),
                'draft' => (clone $registrations)->withStatus(RegistrationStatus::Draft)->count(),
                'in_process' => (clone $registrations)->whereIn('status', [
                    RegistrationStatus::Submitted,
                    RegistrationStatus::UnderReview,
                    RegistrationStatus::Revision,
                ])->count(),
                'verified' => (clone $registrations)->withStatus(RegistrationStatus::Verified)->count(),
                'revision' => (clone $registrations)->withStatus(RegistrationStatus::Revision)->count(),
            ];

            $applicant = $user->applicant;
            $profile = [
                'name' => $applicant?->name ?? $user->name,
                'nik' => $applicant?->maskedNik() ?? '-',
                'email' => $applicant?->email ?? $user->email,
                'phone' => $applicant?->phone ?? '-',
                'complete' => $applicant?->isProfileComplete() ?? false,
                'missing' => $applicant?->missingProfileFields() ?? ['Profil Asesi'],
            ];

            return [
                'role' => 'asesi',
                'title' => 'Dashboard Asesi',
                'subtitle' => $latestRegistration
                    ? 'Progres sertifikasi dan riwayat pendaftaran Anda.'
                    : 'Belum ada pendaftaran. Lengkapi profil dan mulai pendaftaran sertifikasi.',
                'range' => $range,
                'kpis' => [
                    $this->kpi('Status Pendaftaran', $registrationLabel, 'bi-clipboard-plus', 'primary'),
                    $this->kpi('Status Verifikasi APL-01', $apl01Label, 'bi-file-earmark-check', 'info'),
                    $this->kpi('Kelengkapan Dokumen', $documentLabel, 'bi-folder-check', $documentTotal > 0 && $documentValid === $documentTotal ? 'success' : 'warning', $documentTotal > 0 ? $documentValid.' dari '.$documentTotal.' dokumen valid' : null),
                    $this->kpi('Status APL-02', $apl02Label, 'bi-file-earmark-text', 'info'),
                    $this->kpi('Jadwal Asesmen', $scheduleLabel, 'bi-calendar-event', 'primary'),
                    $this->kpi('Status Asesmen', $assessmentLabel, 'bi-clipboard2-check', 'info'),
                    $this->kpi('Status Keputusan', $decisionLabel, 'bi-check2-square', 'warning'),
                    $this->kpi('Status Sertifikat', $certificateLabel, 'bi-award', 'success'),
                ],
                'progress' => [
                    'title' => 'Progres Sertifikasi',
                    'subtitle' => 'Tahapan dihitung dari status aktual pada database.',
                    'steps' => $progress,
                ],
                'charts' => [],
                'tables' => [
                    $this->table('Riwayat Pendaftaran', [
                        'nomor' => 'Nomor',
                        'skema' => 'Skema',
                        'tuk' => 'TUK',
                        'status' => 'Status',
                        'tanggal' => 'Tanggal',
                    ], $registrationHistory, 'Belum ada pendaftaran.'),
                    $this->table('Dokumen yang Perlu Dilengkapi', [
                        'dokumen' => 'Dokumen',
                        'jenis' => 'Jenis',
                        'status' => 'Status',
                    ], $documentRows, 'Tidak ada dokumen yang perlu dilengkapi.'),
                    $this->table('Jadwal Asesmen', [
                        'tanggal' => 'Tanggal',
                        'waktu' => 'Waktu',
                        'tuk' => 'TUK',
                        'skema' => 'Skema',
                        'status' => 'Status',
                    ], $scheduleRows, 'Belum ada jadwal asesmen.'),
                    $this->table('Riwayat Sertifikat', [
                        'nomor' => 'Nomor',
                        'skema' => 'Skema',
                        'status' => 'Status',
                        'terbit' => 'Terbit',
                        'berlaku' => 'Berlaku sampai',
                    ], $certificateRows, 'Belum ada sertifikat diterbitkan.'),
                ],
                'activities' => $this->activities($activities),
                'registration_counts' => $registrationCounts,
                'profile' => $profile,
                'quick_actions' => [
                    $this->shortcut('Lengkapi Profil', 'bi-person-gear', 'applicant.profile.edit'),
                    $this->shortcut('Pendaftaran Baru', 'bi-clipboard-plus', 'registrations.my.create'),
                    $this->shortcut('Riwayat Pendaftaran', 'bi-clock-history', 'registrations.my.index'),
                    $this->shortcut('Isi APL-01', 'bi-file-earmark-text', 'registrations.my.index', 'registrations.view'),
                    $this->shortcut('Isi APL-02', 'bi-file-earmark-check', 'apl02.my.index', 'apl02.view'),
                    $this->shortcut('Upload Dokumen', 'bi-cloud-arrow-up', 'applicant.profile.edit', 'applicants.manage_documents'),
                    $this->shortcut('Lihat Jadwal', 'bi-calendar3', 'assessment-schedules.my.index', 'assessment-schedule.view-own'),
                ],
            ];
        });
    }

    /**
     * @return array{label: string, status: string, description: string, date: string|null}
     */
    private function progressStep(string $label, string $status, string $description, ?string $date): array
    {
        return [
            'label' => $label,
            'status' => $status,
            'description' => $description,
            'date' => $date,
        ];
    }
}
