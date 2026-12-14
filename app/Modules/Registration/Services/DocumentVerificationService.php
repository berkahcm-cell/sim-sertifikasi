<?php

namespace App\Modules\Registration\Services;

use App\Enums\DocumentStatus;
use App\Enums\FormStatus;
use App\Enums\NotificationStatus;
use App\Models\User;
use App\Modules\Notification\Models\Notification;
use App\Modules\Registration\Models\Apl01Document;
use App\Modules\Registration\Models\Apl01Form;
use App\Modules\Registration\Models\Apl01Verification;
use App\Modules\Registration\Models\DocumentVerification;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DocumentVerificationService
{
    /**
     * Status formulir yang masih memungkinkan dokumen diperiksa ulang.
     *
     * @var list<FormStatus>
     */
    private const VERIFIABLE_FORM_STATUSES = [
        FormStatus::Submitted,
        FormStatus::UnderReview,
        FormStatus::Revision,
    ];

    /**
     * Status dokumen yang memicu permintaan revisi otomatis ketika formulir
     * masih berada pada tahap pemeriksaan awal.
     *
     * @var list<FormStatus>
     */
    private const REVISION_TRIGGER_STATUSES = [
        FormStatus::Submitted,
        FormStatus::UnderReview,
    ];

    public function __construct(
        private readonly AuditLogService $audit,
        private readonly Apl01Service $forms,
    ) {}

    public function verify(
        Apl01Form $form,
        Apl01Document $document,
        DocumentStatus $status,
        ?string $notes,
        User $actor,
        Request $request,
    ): DocumentVerification {
        if ($status === DocumentStatus::Pending) {
            throw ValidationException::withMessages([
                'status' => 'Status dokumen tidak dapat diubah kembali menjadi menunggu verifikasi.',
            ]);
        }

        $notes = $this->nullable($notes);

        if (in_array($status, [DocumentStatus::Invalid, DocumentStatus::NeedsRevision], true) && $notes === null) {
            throw ValidationException::withMessages([
                'notes' => "Catatan wajib diisi untuk status {$status->label()}.",
            ]);
        }

        if ((int) $document->apl01_form_id !== (int) $form->getKey()) {
            throw ValidationException::withMessages([
                'document' => 'Dokumen tidak termasuk dalam formulir APL-01 ini.',
            ]);
        }

        return DB::transaction(function () use ($form, $document, $status, $notes, $actor, $request): DocumentVerification {
            /** @var Apl01Form $lockedForm */
            $lockedForm = Apl01Form::query()->whereKey($form->getKey())->lockForUpdate()->firstOrFail();

            /** @var Apl01Document $lockedDocument */
            $lockedDocument = Apl01Document::query()
                ->whereKey($document->getKey())
                ->where('apl01_form_id', $lockedForm->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($lockedForm->status, self::VERIFIABLE_FORM_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'status' => 'Dokumen tidak dapat diverifikasi saat formulir berstatus '.$lockedForm->status->label().'.',
                ]);
            }

            $oldStatus = $lockedDocument->status;
            $lockedDocument->forceFill(['status' => $status])->save();

            $verification = DocumentVerification::create([
                'apl01_document_id' => $lockedDocument->getKey(),
                'verified_by' => $actor->getKey(),
                'status' => $status,
                'notes' => $notes,
                'verified_at' => now(),
            ]);

            $this->audit->record(
                $actor,
                'apl01.document_verified',
                $lockedDocument,
                ['status' => $oldStatus->value],
                [
                    'status' => $status->value,
                    'notes' => $notes,
                    'verification_id' => $verification->getKey(),
                ],
                "Dokumen {$lockedDocument->title} pada {$lockedForm->form_number} diverifikasi sebagai {$status->label()}.",
                $request,
            );

            $revisionRequested = in_array($status, [DocumentStatus::Invalid, DocumentStatus::NeedsRevision], true)
                && in_array($lockedForm->status, self::REVISION_TRIGGER_STATUSES, true);

            if ($revisionRequested) {
                $this->requestRevision($lockedForm, $lockedDocument, $notes, $actor, $request);
            } else {
                $this->notifyDocument($lockedForm, $lockedDocument, $status, $notes);
            }

            return $verification;
        });
    }

    private function requestRevision(
        Apl01Form $form,
        Apl01Document $document,
        ?string $notes,
        User $actor,
        Request $request,
    ): void {
        $from = $form->status;
        $summary = 'Dokumen "'.($document->title ?: $document->original_name).'" ditandai '.$document->status->label().'.';

        if ($notes !== null) {
            $summary .= ' '.$notes;
        }

        $form->forceFill([
            'status' => FormStatus::Revision,
            'reviewed_at' => now(),
            'reviewed_by' => $actor->getKey(),
            'review_notes' => $summary,
            'updated_by' => $actor->getKey(),
        ])->save();

        Apl01Verification::create([
            'apl01_form_id' => $form->getKey(),
            'reviewer_id' => $actor->getKey(),
            'verification_status' => FormStatus::Revision,
            'notes' => $summary,
            'reviewed_at' => now(),
        ]);

        $this->audit->record(
            $actor,
            'apl01.status_changed',
            $form,
            ['status' => $from->value],
            ['status' => FormStatus::Revision->value, 'notes' => $summary],
            "Status formulir {$form->form_number} diubah dari {$from->label()} menjadi ".FormStatus::Revision->label().'.',
            $request,
        );

        $this->forms->notify($form, FormStatus::Revision, $summary);
        $this->notifyDocument($form, $document, $document->status, $notes);
    }

    private function notifyDocument(
        Apl01Form $form,
        Apl01Document $document,
        DocumentStatus $status,
        ?string $notes,
    ): void {
        if (! in_array($status, [DocumentStatus::Invalid, DocumentStatus::NeedsRevision], true)) {
            return;
        }

        $user = $form->registration?->applicant?->user;

        if (! $user) {
            return;
        }

        $titles = [
            DocumentStatus::Invalid->value => 'Dokumen APL-01 tidak valid',
            DocumentStatus::NeedsRevision->value => 'Dokumen APL-01 perlu diperbaiki',
        ];

        $message = "Dokumen \"{$document->title}\" pada {$form->displayNumber()} ditandai {$status->label()}.";

        if ($notes) {
            $message .= ' Catatan: '.$notes;
        }

        Notification::create([
            'user_id' => $user->getKey(),
            'notifiable_type' => $document->getMorphClass(),
            'notifiable_id' => $document->getKey(),
            'type' => 'apl01.document_'.$status->value,
            'title' => $titles[$status->value] ?? 'Pembaruan verifikasi dokumen APL-01',
            'message' => $message,
            'channel' => 'database',
            'status' => NotificationStatus::Sent,
            'sent_at' => now(),
            'data' => [
                'form_number' => $form->form_number,
                'document_id' => $document->getKey(),
                'status' => $status->value,
            ],
        ]);
    }

    private function nullable(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
