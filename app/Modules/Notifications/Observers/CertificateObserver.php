<?php

namespace App\Modules\Notifications\Observers;

use App\Enums\CertificateStatus;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Notifications\Services\NotificationService;

/**
 * Menerjemahkan perubahan siklus hidup sertifikat menjadi notifikasi platform
 * (issued, ready, suspended, revoked, replaced) tanpa mengubah modul sertifikat.
 */
class CertificateObserver
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function created(Certificate $certificate): void
    {
        if (in_array($certificate->status, [CertificateStatus::Issued, CertificateStatus::Active], true)) {
            $this->notifications->certificateIssued($certificate);
        }
    }

    public function updated(Certificate $certificate): void
    {
        $changes = $certificate->getChanges();
        $previousStatus = $certificate->getOriginal('status');
        $previousStatus = $previousStatus instanceof CertificateStatus ? $previousStatus : CertificateStatus::tryFrom((string) $previousStatus);

        if (array_key_exists('status', $changes) && $certificate->status !== $previousStatus) {
            if (in_array($certificate->status, [CertificateStatus::Issued, CertificateStatus::Active], true)) {
                $this->notifications->certificateIssued($certificate);

                return;
            }

            if ($certificate->status === CertificateStatus::Suspended) {
                $this->notifications->certificateSuspended($certificate, $certificate->suspension_reason ?: $certificate->revocation_reason);

                return;
            }

            if ($certificate->status === CertificateStatus::Revoked) {
                $this->notifications->certificateRevoked($certificate, $certificate->revocation_reason);

                return;
            }
        }

        if (array_key_exists('file_path', $changes) && filled($certificate->file_path)) {
            $this->notifications->certificateReady($certificate);
        }

        $metadata = $certificate->metadata;
        if (is_array($metadata) && ! empty($metadata['replacement_certificate_id'])) {
            $replacement = Certificate::query()->find($metadata['replacement_certificate_id']);
            $this->notifications->certificateReplaced($certificate, $replacement);
        }
    }
}
