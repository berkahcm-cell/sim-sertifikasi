<?php

namespace App\Modules\Registration\Services;

use App\Enums\Apl02Status;
use App\Enums\DocumentStatus;
use App\Enums\FormStatus;
use App\Enums\MitraStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TukStatus;
use App\Models\User;
use App\Modules\Registration\Models\Apl01Document;
use App\Modules\Registration\Models\Registration;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Verifikasi administrasi pendaftaran sebagai gerbang sebelum penjadwalan.
 *
 * Modul ini hanya memeriksa kelengkapan administrasi. Hasilnya tidak pernah
 * menjadi keputusan kompetensi, hasil asesmen, atau sertifikat.
 */
class AdministrativeVerificationService
{
    public const DECISION_APPROVE = 'approve';

    public const DECISION_REVISION = 'revision';

    public const DECISION_REJECT = 'reject';

    /**
     * Status item checklist.
     */
    public const STATUS_PASS = 'pass';

    public const STATUS_PENDING = 'pending';

    public const STATUS_FAIL = 'fail';

    public function __construct(
        private readonly Apl01Service $apl01,
        private readonly RegistrationService $registrations,
        private readonly AuditLogService $audit,
    ) {}

    /**
     * @return array{
     *     items: list<array{key: string, label: string, status: string, message: string, link: string|null}>,
     *     ready: bool,
     *     blockers: list<string>
     * }
     */
    public function checklist(Registration $registration): array
    {
        $registration->loadMissing([
            'applicant',
            'scheme',
            'mitra',
            'tuk',
            'apl01Form',
            'apl02Form',
        ]);

        $items = [
            $this->identityItem($registration),
            $this->apl01Item($registration),
            $this->apl02Item($registration),
            $this->documentsItem($registration),
            $this->schemeTukItem($registration),
        ];

        $blockers = array_values(array_map(
            fn (array $item): string => $item['label'],
            array_filter($items, fn (array $item): bool => $item['status'] !== self::STATUS_PASS),
        ));

        return [
            'items' => $items,
            'ready' => $blockers === [],
            'blockers' => $blockers,
        ];
    }

    public function decide(
        Registration $registration,
        string $decision,
        ?string $notes,
        User $actor,
        Request $request,
    ): Registration {
        if (! in_array($decision, [self::DECISION_APPROVE, self::DECISION_REVISION, self::DECISION_REJECT], true)) {
            throw ValidationException::withMessages([
                'decision' => 'Keputusan verifikasi administrasi tidak dikenali.',
            ]);
        }

        $notes = $this->nullable($notes);

        if (in_array($decision, [self::DECISION_REVISION, self::DECISION_REJECT], true) && $notes === null) {
            throw ValidationException::withMessages([
                'notes' => 'Catatan wajib diisi untuk permintaan revisi atau penolakan.',
            ]);
        }

        return DB::transaction(function () use ($registration, $decision, $notes, $actor, $request): Registration {
            /** @var Registration $locked */
            $locked = Registration::query()->whereKey($registration->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [RegistrationStatus::Submitted, RegistrationStatus::UnderReview], true)) {
                throw ValidationException::withMessages([
                    'decision' => 'Verifikasi administrasi hanya dapat dilakukan saat pendaftaran berstatus diajukan atau dalam peninjauan.',
                ]);
            }

            $checklist = $this->checklist($locked);

            if ($decision === self::DECISION_APPROVE && ! $checklist['ready']) {
                throw ValidationException::withMessages([
                    'decision' => 'Kelengkapan administrasi belum terpenuhi: '.implode(', ', $checklist['blockers']).'.',
                ]);
            }

            $target = match ($decision) {
                self::DECISION_APPROVE => RegistrationStatus::Verified,
                self::DECISION_REVISION => RegistrationStatus::Revision,
                self::DECISION_REJECT => RegistrationStatus::Rejected,
            };

            $from = $locked->status;
            $updated = $this->registrations->transition(
                $locked,
                $target,
                ['notes' => $notes],
                $actor,
                $request,
            );

            $this->audit->record(
                $actor,
                'registration.administrative_verification',
                $updated,
                ['status' => $from->value],
                [
                    'status' => $target->value,
                    'decision' => $decision,
                    'notes' => $notes,
                    'checklist' => collect($checklist['items'])
                        ->mapWithKeys(fn (array $item): array => [$item['key'] => $item['status']])
                        ->all(),
                ],
                "Verifikasi administrasi {$updated->displayNumber()} diputuskan sebagai {$target->label()}.",
                $request,
            );

            return $updated;
        });
    }

    /**
     * @return array{key: string, label: string, status: string, message: string, link: string|null}
     */
    private function identityItem(Registration $registration): array
    {
        $applicant = $registration->applicant;

        if (! $applicant) {
            return $this->item('identity', 'Identitas Asesi', self::STATUS_FAIL, 'Profil Asesi tidak ditemukan.');
        }

        $missing = $applicant->missingProfileFields();

        if ($missing !== []) {
            return $this->item(
                'identity',
                'Identitas Asesi',
                self::STATUS_FAIL,
                'Data identitas belum lengkap: '.implode(', ', $missing).'.',
            );
        }

        return $this->item('identity', 'Identitas Asesi', self::STATUS_PASS, 'Data identitas Asesi lengkap.');
    }

    /**
     * @return array{key: string, label: string, status: string, message: string, link: string|null}
     */
    private function apl01Item(Registration $registration): array
    {
        $form = $registration->apl01Form;

        if (! $form) {
            return $this->item('apl01', 'Formulir APL-01', self::STATUS_FAIL, 'Formulir APL-01 belum dibuat.');
        }

        $link = route('apl01.show', $form);

        return match ($form->status) {
            FormStatus::Verified => $this->item('apl01', 'Formulir APL-01', self::STATUS_PASS, 'APL-01 sudah terverifikasi.', $link),
            FormStatus::Submitted, FormStatus::UnderReview => $this->item(
                'apl01',
                'Formulir APL-01',
                self::STATUS_PENDING,
                'APL-01 masih berstatus '.$form->status->label().'.',
                $link,
            ),
            FormStatus::Draft => $this->item('apl01', 'Formulir APL-01', self::STATUS_FAIL, 'APL-01 masih berupa draf.', $link),
            FormStatus::Revision => $this->item('apl01', 'Formulir APL-01', self::STATUS_FAIL, 'APL-01 memerlukan revisi.', $link),
            FormStatus::Rejected => $this->item('apl01', 'Formulir APL-01', self::STATUS_FAIL, 'APL-01 ditolak.', $link),
            default => $this->item(
                'apl01',
                'Formulir APL-01',
                self::STATUS_FAIL,
                'Status APL-01 '.$form->status->label().' belum memenuhi syarat.',
                $link,
            ),
        };
    }

    /**
     * @return array{key: string, label: string, status: string, message: string, link: string|null}
     */
    private function apl02Item(Registration $registration): array
    {
        $form = $registration->apl02Form;

        if (! $form) {
            return $this->item('apl02', 'Formulir APL-02', self::STATUS_FAIL, 'Formulir APL-02 belum dibuat.');
        }

        $link = route('apl02.show', $form);

        return match ($form->status) {
            Apl02Status::Accepted => $this->item('apl02', 'Formulir APL-02', self::STATUS_PASS, 'APL-02 sudah diterima secara administratif.', $link),
            Apl02Status::Submitted, Apl02Status::UnderReview, Apl02Status::Resubmitted => $this->item(
                'apl02',
                'Formulir APL-02',
                self::STATUS_PENDING,
                'APL-02 masih berstatus '.$form->status->label().'.',
                $link,
            ),
            Apl02Status::Draft => $this->item('apl02', 'Formulir APL-02', self::STATUS_FAIL, 'APL-02 masih berupa draf.', $link),
            Apl02Status::Revision => $this->item('apl02', 'Formulir APL-02', self::STATUS_FAIL, 'APL-02 memerlukan revisi.', $link),
            Apl02Status::Rejected => $this->item('apl02', 'Formulir APL-02', self::STATUS_FAIL, 'APL-02 ditolak.', $link),
            default => $this->item(
                'apl02',
                'Formulir APL-02',
                self::STATUS_FAIL,
                'Status APL-02 '.$form->status->label().' belum memenuhi syarat.',
                $link,
            ),
        };
    }

    /**
     * @return array{key: string, label: string, status: string, message: string, link: string|null}
     */
    private function documentsItem(Registration $registration): array
    {
        $requirements = $this->apl01->requirements($registration)
            ->where('is_required', true);

        $form = $registration->apl01Form;
        $link = $form ? route('apl01.show', $form) : null;

        if ($requirements->isEmpty()) {
            return $this->item('documents', 'Dokumen Persyaratan', self::STATUS_PASS, 'Tidak ada persyaratan wajib untuk skema ini.', $link);
        }

        $current = Apl01Document::query()
            ->where('registration_id', $registration->getKey())
            ->where('is_current', true)
            ->get()
            ->keyBy('apl01_requirement_id');

        $missing = [];
        $pending = [];
        $invalid = [];

        foreach ($requirements as $requirement) {
            $document = $current->get($requirement->getKey());

            if (! $document) {
                $missing[] = $requirement->name;

                continue;
            }

            if ($document->status === DocumentStatus::Valid) {
                continue;
            }

            if ($document->status === DocumentStatus::Pending) {
                $pending[] = $requirement->name;

                continue;
            }

            $invalid[] = $requirement->name.' ('.$document->status->label().')';
        }

        if ($missing !== [] || $invalid !== []) {
            $parts = [];

            if ($missing !== []) {
                $parts[] = 'Belum diunggah: '.implode(', ', $missing).'.';
            }

            if ($invalid !== []) {
                $parts[] = 'Belum valid: '.implode(', ', $invalid).'.';
            }

            return $this->item('documents', 'Dokumen Persyaratan', self::STATUS_FAIL, implode(' ', $parts), $link);
        }

        if ($pending !== []) {
            return $this->item(
                'documents',
                'Dokumen Persyaratan',
                self::STATUS_PENDING,
                'Menunggu verifikasi dokumen: '.implode(', ', $pending).'.',
                $link,
            );
        }

        return $this->item(
            'documents',
            'Dokumen Persyaratan',
            self::STATUS_PASS,
            'Seluruh dokumen wajib sudah valid.',
            $link,
        );
    }

    /**
     * @return array{key: string, label: string, status: string, message: string, link: string|null}
     */
    private function schemeTukItem(Registration $registration): array
    {
        $link = route('registrations.show', $registration);
        $issues = [];

        if (! $registration->scheme || ! $registration->scheme->isPublished()) {
            $issues[] = 'Skema tidak aktif, belum terpublikasi, atau kedaluwarsa';
        }

        if (! $registration->mitra || ! $registration->mitra->is_active || $registration->mitra->status !== MitraStatus::Active) {
            $issues[] = 'Mitra tidak aktif';
        }

        if (! $registration->tuk || ! $registration->tuk->is_active || $registration->tuk->status !== TukStatus::Active) {
            $issues[] = 'TUK tidak aktif';
        } elseif ($registration->mitra && (int) $registration->tuk->mitra_id !== (int) $registration->mitra->getKey()) {
            $issues[] = 'TUK tidak terhubung dengan Mitra pendaftaran';
        }

        if ($issues !== []) {
            return $this->item('scheme_tuk', 'Kesesuaian Skema dan TUK', self::STATUS_FAIL, implode('; ', $issues).'.', $link);
        }

        return $this->item('scheme_tuk', 'Kesesuaian Skema dan TUK', self::STATUS_PASS, 'Skema, Mitra, dan TUK sesuai serta aktif.', $link);
    }

    /**
     * @return array{key: string, label: string, status: string, message: string, link: string|null}
     */
    private function item(string $key, string $label, string $status, string $message, ?string $link = null): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'status' => $status,
            'message' => $message,
            'link' => $link,
        ];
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
