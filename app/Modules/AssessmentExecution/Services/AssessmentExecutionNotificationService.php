<?php

namespace App\Modules\AssessmentExecution\Services;

use App\Enums\NotificationStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Notification\Models\Notification;

class AssessmentExecutionNotificationService
{
    public function started(Assessment $execution): void
    {
        $this->notifyAdministrators(
            $execution,
            'assessment_execution.started',
            'Pelaksanaan asesmen dimulai',
            sprintf('Asesmen %s untuk %s mulai dilaksanakan.', $execution->execution_number, $execution->applicant?->name ?? 'asesi'),
            'started:'.$execution->getKey(),
        );
    }

    public function submitted(Assessment $execution): void
    {
        $this->notifyAdministrators(
            $execution,
            'assessment_execution.submitted',
            'Dokumentasi asesmen diserahkan',
            sprintf('Dokumentasi asesmen %s telah diserahkan dan menunggu pemeriksaan.', $execution->execution_number),
            'submitted:'.$execution->getKey(),
        );
    }

    public function returned(Assessment $execution, string $reason): void
    {
        $this->notifyAssessors(
            $execution,
            'assessment_execution.returned',
            'Dokumentasi dikembalikan untuk perbaikan',
            sprintf('Dokumentasi asesmen %s dikembalikan. Alasan: %s.', $execution->execution_number, $reason),
            'returned:'.$execution->getKey().':'.$execution->correction_count,
        );
    }

    public function completed(Assessment $execution): void
    {
        $this->notifyAssessors(
            $execution,
            'assessment_execution.completed',
            'Dokumentasi asesmen diterima',
            sprintf('Dokumentasi asesmen %s telah diterima secara administratif.', $execution->execution_number),
            'completed:'.$execution->getKey(),
        );
    }

    private function notifyAssessors(
        Assessment $execution,
        string $type,
        string $title,
        string $message,
        string $eventKey,
    ): void {
        $execution->loadMissing('executionAssessors.assessor.user');

        foreach ($execution->executionAssessors as $participant) {
            $this->sendToUser($participant->assessor?->user, $execution, $type, $title, $message, $eventKey);
        }
    }

    private function notifyAdministrators(
        Assessment $execution,
        string $type,
        string $title,
        string $message,
        string $eventKey,
    ): void {
        $administrators = User::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($query) => $query->where('name', UserRole::AdminLsp->value))
            ->get();

        foreach ($administrators as $administrator) {
            $this->sendToUser($administrator, $execution, $type, $title, $message, $eventKey);
        }
    }

    private function sendToUser(
        ?User $user,
        Assessment $execution,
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
            ->where('notifiable_type', $execution->getMorphClass())
            ->where('notifiable_id', $execution->getKey())
            ->where('type', $type)
            ->where('data->event_key', $eventKey)
            ->exists();

        if ($exists) {
            return;
        }

        Notification::create([
            'user_id' => $user->getKey(),
            'notifiable_type' => $execution->getMorphClass(),
            'notifiable_id' => $execution->getKey(),
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'channel' => 'database',
            'status' => NotificationStatus::Sent,
            'sent_at' => now(),
            'data' => [
                'event_key' => $eventKey,
                'execution_number' => $execution->execution_number,
                'schedule_number' => $execution->schedule?->schedule_number,
            ],
        ]);
    }
}
