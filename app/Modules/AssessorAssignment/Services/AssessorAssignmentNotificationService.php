<?php

namespace App\Modules\AssessorAssignment\Services;

use App\Enums\NotificationStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\Notification\Models\Notification;
use App\Modules\Scheduling\Models\ScheduleAssessor;

/**
 * Notifikasi in-app untuk alur penawaran dan respons penugasan asesor.
 */
class AssessorAssignmentNotificationService
{
    public function offered(ScheduleAssessor $assignment): void
    {
        $assignment->loadMissing(['schedule', 'assessor.user']);

        $this->sendToUser(
            $assignment->assessor?->user,
            $assignment,
            'assessor_assignment.offered',
            'Penawaran penugasan asesor',
            sprintf(
                'Anda ditawari penugasan %s sebagai %s pada jadwal %s tanggal %s pukul %s. Silakan buka menu Penugasan Saya untuk menerima atau menolak.',
                $assignment->displayNumber(),
                $assignment->roleLabel(),
                $assignment->schedule?->displayNumber() ?? '-',
                $assignment->schedule?->assessment_date?->format('d-m-Y') ?? '-',
                substr((string) $assignment->schedule?->start_time, 0, 5),
            ),
            'offered:'.$assignment->getKey(),
        );
    }

    public function accepted(ScheduleAssessor $assignment): void
    {
        $this->notifyAdministrators(
            $assignment,
            'assessor_assignment.accepted',
            'Asesor menerima penugasan',
            sprintf(
                'Asesor %s menerima penugasan %s pada jadwal %s.',
                $assignment->assessor?->displayName() ?? '-',
                $assignment->displayNumber(),
                $assignment->schedule?->displayNumber() ?? '-',
            ),
            'accepted:'.$assignment->getKey(),
        );
    }

    public function rejected(ScheduleAssessor $assignment): void
    {
        $this->notifyAdministrators(
            $assignment,
            'assessor_assignment.rejected',
            'Asesor menolak penugasan',
            sprintf(
                'Asesor %s menolak penugasan %s pada jadwal %s. Alasan: %s.',
                $assignment->assessor?->displayName() ?? '-',
                $assignment->displayNumber(),
                $assignment->schedule?->displayNumber() ?? '-',
                $assignment->rejection_reason ?: '-',
            ),
            'rejected:'.$assignment->getKey(),
        );
    }

    public function replaced(ScheduleAssessor $old, ScheduleAssessor $new, string $reason): void
    {
        $old->loadMissing(['schedule', 'assessor.user']);

        $this->sendToUser(
            $old->assessor?->user,
            $old,
            'assessor_assignment.replaced',
            'Penugasan asesor diganti',
            sprintf(
                'Penugasan %s pada jadwal %s telah diganti. Alasan: %s.',
                $old->displayNumber(),
                $old->schedule?->displayNumber() ?? '-',
                $reason,
            ),
            'replaced:'.$old->getKey().':'.$new->getKey(),
        );

        $this->offered($new);
    }

    public function cancelled(ScheduleAssessor $assignment, string $reason): void
    {
        $assignment->loadMissing(['schedule', 'assessor.user']);

        $this->sendToUser(
            $assignment->assessor?->user,
            $assignment,
            'assessor_assignment.cancelled',
            'Penugasan asesor dibatalkan',
            sprintf(
                'Penugasan %s pada jadwal %s dibatalkan. Alasan: %s.',
                $assignment->displayNumber(),
                $assignment->schedule?->displayNumber() ?? '-',
                $reason,
            ),
            'cancelled:'.$assignment->getKey(),
        );
    }

    private function notifyAdministrators(
        ScheduleAssessor $assignment,
        string $type,
        string $title,
        string $message,
        string $eventKey,
    ): void {
        $assignment->loadMissing(['schedule']);

        $administrators = User::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($query) => $query->where('name', UserRole::AdminLsp->value))
            ->get();

        foreach ($administrators as $administrator) {
            $this->sendToUser($administrator, $assignment, $type, $title, $message, $eventKey);
        }
    }

    private function sendToUser(
        ?User $user,
        ScheduleAssessor $assignment,
        string $type,
        string $title,
        string $message,
        string $eventKey,
    ): void {
        if (! $user instanceof User || ! $user->is_active) {
            return;
        }

        $exists = Notification::query()
            ->where('user_id', $user->getKey())
            ->where('notifiable_type', $assignment->getMorphClass())
            ->where('notifiable_id', $assignment->getKey())
            ->where('type', $type)
            ->where('data->event_key', $eventKey)
            ->exists();

        if ($exists) {
            return;
        }

        Notification::create([
            'user_id' => $user->getKey(),
            'notifiable_type' => $assignment->getMorphClass(),
            'notifiable_id' => $assignment->getKey(),
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'channel' => 'database',
            'status' => NotificationStatus::Sent,
            'sent_at' => now(),
            'data' => [
                'event_key' => $eventKey,
                'assignment_number' => $assignment->assignment_number,
                'schedule_number' => $assignment->schedule?->schedule_number,
            ],
        ]);
    }
}
