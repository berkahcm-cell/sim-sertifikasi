<?php

namespace App\Modules\Notifications\Services;

use App\Enums\NotificationStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\Notification\Models\Notification;
use App\Modules\Notifications\Notifications\PlatformNotification;
use App\Modules\PaymentManagement\Models\Payment;
use App\Modules\Payments\Models\Invoice;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\Scheduling\Models\ScheduleAssessor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;

class NotificationService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function notify(
        ?User $user,
        string $type,
        string $title,
        string $message,
        array $data = [],
        ?string $url = null,
        ?string $category = null,
        ?Model $subject = null,
        ?string $eventKey = null,
    ): void {
        if (! $user instanceof User) {
            return;
        }

        $eventKey ??= $type.':'.($subject?->getKey() ?? '0');
        $category ??= $this->categoryFor($type);

        if (PlatformNotification::existsFor($user, $type, $eventKey)) {
            return;
        }

        if ($subject) {
            $data['notifiable_type'] = $subject->getMorphClass();
            $data['notifiable_id'] = $subject->getKey();
        }

        $user->notify(new PlatformNotification(
            $type,
            $title,
            $message,
            $category,
            $data,
            $url,
            $eventKey,
        ));
    }

    public function notifyAdminsLsp(
        string $type,
        string $title,
        string $message,
        array $data = [],
        ?string $url = null,
        ?Model $subject = null,
        ?string $eventKey = null,
        ?int $exceptUserId = null,
    ): void {
        $admins = User::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($query) => $query->where('name', UserRole::AdminLsp->value))
            ->get();

        foreach ($admins as $admin) {
            if ($exceptUserId && (int) $admin->getKey() === $exceptUserId) {
                continue;
            }

            $this->notify($admin, $type, $title, $message, $data, $url, 'payment', $subject, $eventKey);
        }
    }

    public function invoiceIssued(Invoice $invoice, ?User $actor = null): void
    {
        $invoice->loadMissing(['applicant.user', 'scheme']);
        $user = $invoice->applicant?->user;

        $this->notify(
            $user,
            'invoice.issued',
            'Invoice sertifikasi diterbitkan',
            sprintf(
                'Invoice %s untuk skema %s telah diterbitkan dengan total Rp%s dan jatuh tempo %s.',
                $invoice->invoice_number,
                $invoice->scheme?->name ?? '-',
                number_format((float) $invoice->total_amount, 0, ',', '.'),
                $invoice->due_date?->format('d-m-Y') ?? '-',
            ),
            [
                'invoice_id' => $invoice->getKey(),
                'invoice_number' => $invoice->invoice_number,
                'total_amount' => (float) $invoice->total_amount,
                'due_date' => $invoice->due_date?->toDateString(),
            ],
            route('payments.my.invoices.show', $invoice),
            'payment',
            $invoice,
            'invoice.issued:'.$invoice->getKey(),
        );
    }

    public function invoiceDueSoon(Invoice $invoice, int $daysLeft): void
    {
        $invoice->loadMissing(['applicant.user', 'scheme']);
        $user = $invoice->applicant?->user;

        $this->notify(
            $user,
            'invoice.due_soon',
            'Invoice mendekati jatuh tempo',
            sprintf(
                'Invoice %s akan jatuh tempo dalam %d hari (%s). Segera lakukan pembayaran.',
                $invoice->invoice_number,
                $daysLeft,
                $invoice->due_date?->format('d-m-Y') ?? '-',
            ),
            [
                'invoice_id' => $invoice->getKey(),
                'invoice_number' => $invoice->invoice_number,
                'due_date' => $invoice->due_date?->toDateString(),
                'days_left' => $daysLeft,
            ],
            route('payments.my.invoices.show', $invoice),
            'payment',
            $invoice,
            'invoice.due_soon:'.$invoice->getKey().':'.($invoice->due_date?->toDateString() ?? '-'),
        );
    }

    public function invoicePaid(Invoice $invoice): void
    {
        $invoice->loadMissing(['applicant.user', 'scheme']);

        $this->notify(
            $invoice->applicant?->user,
            'invoice.paid',
            'Invoice telah lunas',
            sprintf('Invoice %s telah lunas. Terima kasih atas pembayaran Anda.', $invoice->invoice_number),
            [
                'invoice_id' => $invoice->getKey(),
                'invoice_number' => $invoice->invoice_number,
                'total_amount' => (float) $invoice->total_amount,
            ],
            route('payments.my.invoices.show', $invoice),
            'payment',
            $invoice,
            'invoice.paid:'.$invoice->getKey(),
        );
    }

    public function paymentSubmitted(Payment $payment): void
    {
        $payment->loadMissing(['applicant.user', 'invoice']);
        $invoiceNumber = $payment->invoice?->invoice_number ?? '-';
        $data = [
            'payment_id' => $payment->getKey(),
            'payment_number' => $payment->payment_number,
            'invoice_id' => $payment->invoice_id,
            'invoice_number' => $invoiceNumber,
            'amount' => (float) $payment->amount,
        ];

        $this->notify(
            $payment->applicant?->user,
            'payment.submitted',
            'Pembayaran diajukan',
            sprintf('Pembayaran %s untuk invoice %s telah diajukan dan menunggu verifikasi Admin LSP.', $payment->payment_number, $invoiceNumber),
            $data,
            route('payments.my.show', $payment),
            'payment',
            $payment,
            'payment.submitted:'.$payment->getKey(),
        );

        $this->notifyAdminsLsp(
            'payment.submitted',
            'Pembayaran baru menunggu verifikasi',
            sprintf('Pembayaran %s sebesar Rp%s untuk invoice %s menunggu verifikasi.', $payment->payment_number, number_format((float) $payment->amount, 0, ',', '.'), $invoiceNumber),
            $data,
            route('admin.payments.show', $payment),
            $payment,
            'payment.submitted:'.$payment->getKey(),
        );
    }

    public function paymentUnderReview(Payment $payment): void
    {
        $payment->loadMissing(['applicant.user', 'invoice']);

        $this->notify(
            $payment->applicant?->user,
            'payment.under_review',
            'Pembayaran sedang diverifikasi',
            sprintf('Pembayaran %s untuk invoice %s sedang diverifikasi oleh Admin LSP.', $payment->payment_number, $payment->invoice?->invoice_number ?? '-'),
            [
                'payment_id' => $payment->getKey(),
                'payment_number' => $payment->payment_number,
                'status' => $payment->payment_status?->value,
            ],
            route('payments.my.show', $payment),
            'payment',
            $payment,
            'payment.under_review:'.$payment->getKey(),
        );
    }

    public function paymentVerified(Payment $payment): void
    {
        $payment->loadMissing(['applicant.user', 'invoice']);

        $this->notify(
            $payment->applicant?->user,
            'payment.verified',
            'Pembayaran terverifikasi',
            sprintf('Pembayaran %s sebesar Rp%s telah terverifikasi.', $payment->payment_number, number_format((float) $payment->amount, 0, ',', '.')),
            [
                'payment_id' => $payment->getKey(),
                'payment_number' => $payment->payment_number,
                'invoice_id' => $payment->invoice_id,
                'amount' => (float) $payment->amount,
            ],
            route('payments.my.show', $payment),
            'payment',
            $payment,
            'payment.verified:'.$payment->getKey(),
        );
    }

    public function paymentRejected(Payment $payment, string $reason): void
    {
        $payment->loadMissing(['applicant.user', 'invoice']);

        $this->notify(
            $payment->applicant?->user,
            'payment.rejected',
            'Pembayaran ditolak',
            sprintf('Pembayaran %s ditolak. Alasan: %s.', $payment->payment_number, $reason),
            [
                'payment_id' => $payment->getKey(),
                'payment_number' => $payment->payment_number,
                'reason' => $reason,
            ],
            route('payments.my.show', $payment),
            'payment',
            $payment,
            'payment.rejected:'.$payment->getKey().':'.md5($reason),
        );
    }

    public function scheduleCreated(AssessmentSchedule $schedule, ?User $actor = null): void
    {
        $schedule->loadMissing('creator');

        $this->notify(
            $schedule->creator,
            'schedule.created',
            'Jadwal asesmen dibuat',
            sprintf('Jadwal %s pada %s berhasil dibuat.', $schedule->displayNumber(), $schedule->assessment_date?->format('d-m-Y') ?? '-'),
            ['schedule_id' => $schedule->getKey(), 'schedule_number' => $schedule->schedule_number],
            route('assessment-schedules.show', $schedule),
            'assessment',
            $schedule,
            'schedule.created:'.$schedule->getKey(),
        );
    }

    public function scheduleChanged(AssessmentSchedule $schedule, string $reason): void
    {
        $schedule->loadMissing('scheduleApplicants.registration.applicant.user');

        $eventKey = 'schedule.changed:'.$schedule->getKey().':'.($schedule->updated_at?->timestamp ?? time());

        foreach ($schedule->scheduleApplicants as $participant) {
            if (! $participant->status->occupiesCapacity()) {
                continue;
            }

            $this->notify(
                $participant->registration?->applicant?->user,
                'schedule.changed',
                'Jadwal asesmen berubah',
                sprintf('Jadwal %s mengalami perubahan: %s.', $schedule->displayNumber(), $reason),
                ['schedule_id' => $schedule->getKey(), 'schedule_number' => $schedule->schedule_number, 'reason' => $reason],
                $this->routeOrNull('assessment-schedules.show', $schedule),
                'assessment',
                $schedule,
                $eventKey,
            );
        }
    }

    public function scheduleUpcoming(AssessmentSchedule $schedule, Registration $registration): void
    {
        $this->notify(
            $registration->applicant?->user,
            'schedule.upcoming',
            'Jadwal asesmen mendekati',
            sprintf(
                'Jadwal %s akan dilaksanakan pada %s pukul %s.',
                $schedule->displayNumber(),
                $schedule->assessment_date?->format('d-m-Y') ?? '-',
                substr((string) $schedule->start_time, 0, 5),
            ),
            ['schedule_id' => $schedule->getKey(), 'schedule_number' => $schedule->schedule_number, 'registration_id' => $registration->getKey()],
            $this->routeOrNull('assessment-schedules.show', $schedule),
            'assessment',
            $schedule,
            'schedule.upcoming:'.$schedule->getKey().':'.$registration->getKey(),
        );
    }

    public function assignmentCreated(ScheduleAssessor $assignment): void
    {
        $assignment->loadMissing(['assessor.user', 'schedule']);

        $this->notify(
            $assignment->assessor?->user,
            'assessor_assignment.created',
            'Penugasan asesor dibuat',
            sprintf('Anda ditugaskan pada jadwal %s sebagai %s.', $assignment->schedule?->displayNumber() ?? '-', $assignment->roleLabel()),
            ['assignment_id' => $assignment->getKey(), 'assignment_number' => $assignment->assignment_number],
            route('assessor-assignments.my.index'),
            'assessment',
            $assignment,
            'assignment.created:'.$assignment->getKey(),
        );
    }

    public function assessmentResultSubmitted(AssessmentResult $result): void
    {
        $result->loadMissing(['leadAssessor.user', 'registration.applicant']);

        $this->notifyAdminsLsp(
            'assessment_result.submitted',
            'Hasil asesmen diajukan',
            sprintf('Laporan hasil asesmen %s telah diajukan dan menunggu review.', $result->result_number),
            ['result_id' => $result->getKey(), 'result_number' => $result->result_number],
            route('assessment-results.show', $result),
            $result,
            'assessment_result.submitted:'.$result->getKey().':'.($result->version_number ?? 1),
        );
    }

    public function assessmentResultReturned(AssessmentResult $result, string $reason): void
    {
        $result->loadMissing(['leadAssessor.user']);

        $this->notify(
            $result->leadAssessor?->user,
            'assessment_result.returned',
            'Laporan asesmen dikembalikan',
            sprintf('Laporan hasil asesmen %s dikembalikan untuk perbaikan. Alasan: %s.', $result->result_number, $reason),
            ['result_id' => $result->getKey(), 'result_number' => $result->result_number, 'reason' => $reason],
            route('assessment-results.show', $result),
            'assessment',
            $result,
            'assessment_result.returned:'.$result->getKey().':'.($result->version_number ?? 1),
        );
    }

    public function certificationDecisionDecided(CertificationDecision $decision): void
    {
        $decision->loadMissing(['registration.applicant.user']);

        $this->notify(
            $decision->registration?->applicant?->user,
            'certification_decision.decided',
            'Keputusan sertifikasi ditetapkan',
            sprintf('Keputusan sertifikasi %s telah ditetapkan dengan status %s.', $decision->decision_number ?? '-', $decision->decision_status?->label() ?? '-'),
            [
                'decision_id' => $decision->getKey(),
                'decision_number' => $decision->decision_number,
                'decision_status' => $decision->decision_status?->value,
            ],
            route('certification-decisions.show', $decision),
            'certificate',
            $decision,
            'certification_decision.decided:'.$decision->getKey().':'.($decision->decision_status?->value ?? ''),
        );
    }

    public function certificateIssued(Certificate $certificate): void
    {
        $certificate->loadMissing(['applicant.user', 'scheme']);

        $this->notify(
            $certificate->applicant?->user,
            'certificate.issued',
            'Sertifikat diterbitkan',
            sprintf('Sertifikat %s untuk skema %s telah diterbitkan dan siap diunduh.', $certificate->certificate_number, $certificate->scheme?->name ?? '-'),
            ['certificate_id' => $certificate->getKey(), 'certificate_number' => $certificate->certificate_number],
            $this->routeOrNull('certificates.show', $certificate),
            'certificate',
            $certificate,
            'certificate.issued:'.$certificate->getKey(),
        );

        if (filled($certificate->file_path)) {
            $this->certificateReady($certificate);
        }
    }

    public function certificateReady(Certificate $certificate): void
    {
        $certificate->loadMissing(['applicant.user']);

        $this->notify(
            $certificate->applicant?->user,
            'certificate.ready',
            'Sertifikat siap diunduh',
            sprintf('Sertifikat %s siap diunduh pada portal SIM-SERTI.', $certificate->certificate_number),
            ['certificate_id' => $certificate->getKey(), 'certificate_number' => $certificate->certificate_number],
            $this->routeOrNull('certificates.show', $certificate),
            'certificate',
            $certificate,
            'certificate.ready:'.$certificate->getKey(),
        );
    }

    public function certificateSuspended(Certificate $certificate, ?string $reason = null): void
    {
        $certificate->loadMissing(['applicant.user']);

        $this->notify(
            $certificate->applicant?->user,
            'certificate.suspended',
            'Sertifikat ditangguhkan',
            sprintf('Sertifikat %s ditangguhkan.%s', $certificate->certificate_number, $reason ? ' Alasan: '.$reason.'.' : ''),
            ['certificate_id' => $certificate->getKey(), 'certificate_number' => $certificate->certificate_number, 'reason' => $reason],
            $this->routeOrNull('certificates.show', $certificate),
            'certificate',
            $certificate,
            'certificate.suspended:'.$certificate->getKey().':'.($certificate->updated_at?->timestamp ?? time()),
        );
    }

    public function certificateRevoked(Certificate $certificate, ?string $reason = null): void
    {
        $certificate->loadMissing(['applicant.user']);

        $this->notify(
            $certificate->applicant?->user,
            'certificate.revoked',
            'Sertifikat dicabut',
            sprintf('Sertifikat %s telah dicabut.%s', $certificate->certificate_number, $reason ? ' Alasan: '.$reason.'.' : ''),
            ['certificate_id' => $certificate->getKey(), 'certificate_number' => $certificate->certificate_number, 'reason' => $reason],
            $this->routeOrNull('certificates.show', $certificate),
            'certificate',
            $certificate,
            'certificate.revoked:'.$certificate->getKey().':'.($certificate->revoked_at?->timestamp ?? time()),
        );
    }

    public function certificateReplaced(Certificate $certificate, ?Certificate $replacement = null): void
    {
        $certificate->loadMissing(['applicant.user']);

        $this->notify(
            $certificate->applicant?->user,
            'certificate.replaced',
            'Sertifikat diganti',
            sprintf('Sertifikat %s telah diganti%s.', $certificate->certificate_number, $replacement ? ' dengan '.$replacement->certificate_number : ''),
            [
                'certificate_id' => $certificate->getKey(),
                'certificate_number' => $certificate->certificate_number,
                'replacement_certificate_id' => $replacement?->getKey(),
            ],
            $this->routeOrNull('certificates.show', $certificate),
            'certificate',
            $certificate,
            'certificate.replaced:'.$certificate->getKey().':'.($replacement?->getKey() ?? 0),
        );
    }

    /**
     * Menghasilkan URL hanya bila route tersedia sehingga event notifikasi
     * tidak pernah gagal karena modul tujuan belum terpasang.
     */
    private function routeOrNull(string $name, mixed ...$parameters): ?string
    {
        if (! Route::has($name)) {
            return null;
        }

        try {
            return route($name, ...$parameters);
        } catch (\Throwable) {
            return null;
        }
    }

    public function markAsRead(Notification $notification, User $user): void
    {
        if ((int) $notification->user_id !== (int) $user->getKey()) {
            abort(404);
        }

        $notification->markAsRead();
    }

    public function markAllAsRead(User $user): int
    {
        return Notification::query()
            ->where('user_id', $user->getKey())
            ->whereNull('read_at')
            ->update([
                'read_at' => now(),
                'status' => NotificationStatus::Read->value,
                'updated_at' => now(),
            ]);
    }

    public function categoryFor(string $type): string
    {
        return match (true) {
            str_starts_with($type, 'invoice.'),
            str_starts_with($type, 'payment.') => 'payment',
            str_starts_with($type, 'certificate.'),
            str_starts_with($type, 'certification_decision.') => 'certificate',
            str_starts_with($type, 'schedule.'),
            str_starts_with($type, 'assessor_assignment.'),
            str_starts_with($type, 'assessment_result.'),
            str_starts_with($type, 'assessment_execution.') => 'assessment',
            str_starts_with($type, 'backup.'),
            str_starts_with($type, 'restore.') => 'backup',
            default => 'general',
        };
    }
}
