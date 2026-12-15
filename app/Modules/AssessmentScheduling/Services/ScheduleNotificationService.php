<?php

namespace App\Modules\AssessmentScheduling\Services;

use App\Enums\NotificationStatus;
use App\Models\User;
use App\Modules\Notification\Models\Notification;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\Scheduling\Models\ScheduleApplicant;

/**
 * Notifikasi in-app penjadwalan.
 *
 * Setiap notifikasi memakai event_key unik sehingga pemanggilan ulang tidak
 * membuat notifikasi ganda. Email tidak diasumsikan terkirim; channel tetap
 * database sampai konfigurasi SMTP diverifikasi.
 */
class ScheduleNotificationService
{
    public function participantAdded(ScheduleApplicant $participant): void
    {
        $schedule = $this->schedule($participant);

        $this->send(
            $participant->registration,
            $schedule,
            'schedule.participant_added',
            'Anda terdaftar pada jadwal asesmen',
            sprintf(
                'Anda telah ditambahkan ke jadwal %s pada %s pukul %s.',
                $schedule->displayNumber(),
                $schedule->assessment_date?->format('d-m-Y') ?? '-',
                $this->time($schedule),
            ),
            'participant_added:'.$participant->getKey(),
        );
    }

    public function participantConfirmed(ScheduleApplicant $participant): void
    {
        $schedule = $this->schedule($participant);

        $this->send(
            $participant->registration,
            $schedule,
            'schedule.participant_confirmed',
            'Keikutsertaan Anda dikonfirmasi',
            sprintf('Keikutsertaan Anda pada jadwal %s telah dikonfirmasi.', $schedule->displayNumber()),
            'participant_confirmed:'.$participant->getKey(),
        );
    }

    public function participantCancelled(ScheduleApplicant $participant): void
    {
        $schedule = $this->schedule($participant);

        $this->send(
            $participant->registration,
            $schedule,
            'schedule.participant_cancelled',
            'Keikutsertaan Anda dibatalkan',
            sprintf(
                'Keikutsertaan Anda pada jadwal %s dibatalkan. Alasan: %s.',
                $schedule->displayNumber(),
                $participant->cancellation_reason ?: '-',
            ),
            'participant_cancelled:'.$participant->getKey(),
        );
    }

    public function scheduleChanged(AssessmentSchedule $schedule, string $reason): void
    {
        $this->sendToParticipants(
            $schedule,
            'schedule.changed',
            'Jadwal asesmen berubah',
            sprintf(
                'Jadwal %s mengalami perubahan: %s. Silakan periksa detail jadwal terbaru.',
                $schedule->displayNumber(),
                $reason,
            ),
            'changed:'.$schedule->getKey().':'.($schedule->updated_at?->timestamp ?? time()),
        );
    }

    public function scheduleRescheduled(AssessmentSchedule $old, AssessmentSchedule $new, string $reason): void
    {
        $this->sendToParticipants(
            $new,
            'schedule.rescheduled',
            'Jadwal asesmen dijadwalkan ulang',
            sprintf(
                'Jadwal asesmen Anda berubah dari %s menjadi %s. Alasan: %s.',
                $old->displayNumber(),
                $new->displayNumber(),
                $reason,
            ),
            'rescheduled:'.$old->getKey().':'.$new->getKey(),
        );
    }

    public function scheduleConfirmed(AssessmentSchedule $schedule): void
    {
        $this->sendToParticipants(
            $schedule,
            'schedule.confirmed',
            'Jadwal asesmen dikonfirmasi',
            sprintf('Jadwal %s telah dikonfirmasi.', $schedule->displayNumber()),
            'confirmed:'.$schedule->getKey(),
        );
    }

    public function scheduleCancelled(AssessmentSchedule $schedule, string $reason): void
    {
        $this->sendToParticipants(
            $schedule,
            'schedule.cancelled',
            'Jadwal asesmen dibatalkan',
            sprintf('Jadwal %s dibatalkan. Alasan: %s.', $schedule->displayNumber(), $reason),
            'cancelled:'.$schedule->getKey(),
        );
    }

    public function scheduleUpcoming(AssessmentSchedule $schedule, Registration $registration): void
    {
        $this->send(
            $registration,
            $schedule,
            'schedule.upcoming',
            'Jadwal asesmen mendekati',
            sprintf(
                'Jadwal %s akan dilaksanakan pada %s pukul %s. Mohon hadir tepat waktu.',
                $schedule->displayNumber(),
                $schedule->assessment_date?->format('d-m-Y') ?? '-',
                $this->time($schedule),
            ),
            'upcoming:'.$schedule->getKey().':'.$registration->getKey(),
        );
    }

    private function sendToParticipants(
        AssessmentSchedule $schedule,
        string $type,
        string $title,
        string $message,
        string $eventKeyPrefix,
    ): void {
        $schedule->loadMissing('scheduleApplicants.registration');

        foreach ($schedule->scheduleApplicants as $participant) {
            if (! $participant->status->occupiesCapacity()) {
                continue;
            }

            $this->send(
                $participant->registration,
                $schedule,
                $type,
                $title,
                $message,
                $eventKeyPrefix.':'.$participant->registration_id,
            );
        }
    }

    private function send(
        ?Registration $registration,
        AssessmentSchedule $schedule,
        string $type,
        string $title,
        string $message,
        string $eventKey,
    ): void {
        $user = $registration?->applicant?->user;

        if (! $user instanceof User) {
            return;
        }

        $exists = Notification::query()
            ->where('user_id', $user->getKey())
            ->where('notifiable_type', $schedule->getMorphClass())
            ->where('notifiable_id', $schedule->getKey())
            ->where('type', $type)
            ->where('data->event_key', $eventKey)
            ->exists();

        if ($exists) {
            return;
        }

        Notification::create([
            'user_id' => $user->getKey(),
            'notifiable_type' => $schedule->getMorphClass(),
            'notifiable_id' => $schedule->getKey(),
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'channel' => 'database',
            'status' => NotificationStatus::Sent,
            'sent_at' => now(),
            'data' => [
                'event_key' => $eventKey,
                'schedule_number' => $schedule->schedule_number,
                'schedule_status' => $schedule->status->value,
            ],
        ]);
    }

    private function schedule(ScheduleApplicant $participant): AssessmentSchedule
    {
        $participant->loadMissing(['schedule', 'registration.applicant.user']);

        return $participant->schedule;
    }

    private function time(AssessmentSchedule $schedule): string
    {
        return substr((string) $schedule->start_time, 0, 5);
    }
}
