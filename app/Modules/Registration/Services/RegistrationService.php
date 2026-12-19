<?php

namespace App\Modules\Registration\Services;

use App\Enums\MitraStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TukStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Payments\Services\InvoiceService;
use App\Modules\Registration\Models\Registration;
use App\Modules\Registration\Models\RegistrationStatusHistory;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegistrationService
{
    public function __construct(
        private readonly RegistrationNumberGenerator $numbers,
        private readonly RegistrationNotifier $notifier,
        private readonly AuditLogService $audit,
        private readonly InvoiceService $invoices,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveDraft(Registration $registration, array $data, User $actor, Request $request): Registration
    {
        if (! $registration->isEditableByApplicant()) {
            throw ValidationException::withMessages([
                'status' => 'Pendaftaran dengan status '.$registration->status->label().' tidak dapat diubah.',
            ]);
        }

        return DB::transaction(function () use ($registration, $data, $actor, $request): Registration {
            /** @var Registration $locked */
            $locked = Registration::query()->whereKey($registration->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->isEditableByApplicant()) {
                throw ValidationException::withMessages([
                    'status' => 'Pendaftaran sudah berubah status dan tidak dapat diubah.',
                ]);
            }

            $selection = $this->validateSelection($data);
            $old = $this->auditValues($locked);

            $locked->fill([
                'scheme_id' => $selection['scheme']->getKey(),
                'scheme_version_id' => $selection['scheme_version_id'],
                'mitra_id' => $selection['mitra']->getKey(),
                'tuk_id' => $selection['tuk']->getKey(),
                'notes' => $this->nullable($data['notes'] ?? null),
                'updated_by' => $actor->getKey(),
            ])->save();

            $this->audit->record(
                $actor,
                'registration.updated',
                $locked,
                $old,
                $this->auditValues($locked->fresh()),
                "Draf pendaftaran {$locked->displayNumber()} diperbarui.",
                $request,
            );

            return $locked;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createDraft(User $actor, array $data, Request $request): Registration
    {
        $applicant = $actor->applicant;

        if (! $applicant) {
            throw ValidationException::withMessages([
                'applicant' => 'Profil Asesi belum tersedia. Lengkapi profil terlebih dahulu.',
            ]);
        }

        return DB::transaction(function () use ($actor, $applicant, $data, $request): Registration {
            $selection = $this->validateSelection($data);
            $source = $this->sourceFor($actor);

            $registration = Registration::create([
                'applicant_id' => $applicant->getKey(),
                'scheme_id' => $selection['scheme']->getKey(),
                'scheme_version_id' => $selection['scheme_version_id'],
                'mitra_id' => $selection['mitra']->getKey(),
                'tuk_id' => $selection['tuk']->getKey(),
                'status' => RegistrationStatus::Draft,
                'source' => $source,
                'created_by' => $actor->getKey(),
                'updated_by' => $actor->getKey(),
                'registered_at' => now(),
                'notes' => $this->nullable($data['notes'] ?? null),
            ]);

            RegistrationStatusHistory::create([
                'registration_id' => $registration->getKey(),
                'from_status' => null,
                'to_status' => RegistrationStatus::Draft,
                'notes' => 'Draf pendaftaran dibuat.',
                'changed_by' => $actor->getKey(),
            ]);

            $this->audit->record(
                $actor,
                'registration.created',
                $registration,
                null,
                $this->auditValues($registration),
                'Draf pendaftaran dibuat untuk skema '.$selection['scheme']->name.'.',
                $request,
            );

            return $registration;
        });
    }

    public function submit(Registration $registration, User $actor, Request $request): Registration
    {
        $attempts = max((int) config('sim_serti.registration_number_max_retries', 5), 1);

        for ($attempt = 1; ; $attempt++) {
            try {
                return DB::transaction(function () use ($registration, $actor, $request): Registration {
                    /** @var Registration $locked */
                    $locked = Registration::query()->whereKey($registration->getKey())->lockForUpdate()->firstOrFail();

                    if (! $locked->canBeSubmitted()) {
                        throw ValidationException::withMessages([
                            'status' => 'Pendaftaran dengan status '.$locked->status->label().' tidak dapat dikirim.',
                        ]);
                    }

                    $applicant = $locked->applicant;

                    if (! $applicant || ! $applicant->isProfileComplete()) {
                        throw ValidationException::withMessages([
                            'profile' => 'Profil Asesi belum lengkap. Lengkapi: '.implode(', ', $applicant?->missingProfileFields() ?? ['Profil']).'.',
                        ]);
                    }

                    $selection = $this->validateSelection([
                        'scheme_id' => $locked->scheme_id,
                        'mitra_id' => $locked->mitra_id,
                        'tuk_id' => $locked->tuk_id,
                    ]);

                    $from = $locked->status;
                    $number = $locked->registration_number ?: $this->numbers->generate();

                    $locked->forceFill([
                        'scheme_id' => $selection['scheme']->getKey(),
                        'scheme_version_id' => $selection['scheme_version_id'],
                        'mitra_id' => $selection['mitra']->getKey(),
                        'tuk_id' => $selection['tuk']->getKey(),
                        'registration_number' => $number,
                        'status' => RegistrationStatus::Submitted,
                        'submitted_at' => now(),
                        'registered_at' => $locked->registered_at ?: now(),
                        'updated_by' => $actor->getKey(),
                    ])->save();

                    $this->recordHistory($locked, $from, RegistrationStatus::Submitted, 'Pendaftaran dikirim oleh Asesi.', $actor);

                    $this->audit->record(
                        $actor,
                        'registration.submitted',
                        $locked,
                        ['status' => $from->value],
                        ['status' => RegistrationStatus::Submitted->value, 'registration_number' => $number],
                        "Pendaftaran {$number} dikirim untuk verifikasi.",
                        $request,
                    );

                    $this->notifier->notify(
                        $locked,
                        'registration.submitted',
                        'Pendaftaran berhasil dikirim',
                        "Pendaftaran {$number} telah diterima dan menunggu verifikasi.",
                    );

                    // Buat invoice draf otomatis bila tarif efektif tersedia.
                    // Tanpa tarif, pendaftaran tetap berjalan normal.
                    $this->invoices->autoCreateForRegistration($locked, $actor, $request);

                    return $locked;
                });
            } catch (QueryException $exception) {
                if ($attempt < $attempts && $this->isUniqueViolation($exception)) {
                    continue;
                }

                throw $exception;
            }
        }
    }

    /**
     * Transisi status oleh admin yang berwenang.
     *
     * @param  array<string, mixed>  $data
     */
    public function transition(
        Registration $registration,
        RegistrationStatus $target,
        array $data,
        User $actor,
        Request $request,
    ): Registration {
        return DB::transaction(function () use ($registration, $target, $data, $actor, $request): Registration {
            /** @var Registration $locked */
            $locked = Registration::query()->whereKey($registration->getKey())->lockForUpdate()->firstOrFail();
            $from = $locked->status;

            if (! $from->canTransitionTo($target)) {
                throw ValidationException::withMessages([
                    'status' => "Transisi dari {$from->label()} ke {$target->label()} tidak diizinkan.",
                ]);
            }

            if ($target === RegistrationStatus::Submitted) {
                throw ValidationException::withMessages([
                    'status' => 'Pengiriman ulang pendaftaran hanya dapat dilakukan oleh Asesi.',
                ]);
            }

            $notes = $this->nullable($data['notes'] ?? null);

            if ($target->requiresReason() && $notes === null) {
                throw ValidationException::withMessages([
                    'notes' => "Catatan wajib diisi untuk status {$target->label()}.",
                ]);
            }

            $attributes = [
                'status' => $target,
                'updated_by' => $actor->getKey(),
            ];

            if ($target === RegistrationStatus::Verified) {
                $attributes['verified_at'] = now();
                $attributes['verified_by'] = $actor->getKey();
                $attributes['rejection_reason'] = null;
            }

            if ($target === RegistrationStatus::Revision) {
                $attributes['revision_notes'] = $notes;
            }

            if ($target === RegistrationStatus::Rejected) {
                $attributes['rejection_reason'] = $notes;
            }

            if ($target === RegistrationStatus::Withdrawn) {
                $attributes['withdrawn_at'] = now();
                $attributes['withdrawal_reason'] = $notes;
            }

            $locked->forceFill($attributes)->save();
            $this->recordHistory($locked, $from, $target, $notes, $actor);

            $this->audit->record(
                $actor,
                'registration.status_changed',
                $locked,
                ['status' => $from->value],
                ['status' => $target->value, 'notes' => $notes],
                "Status pendaftaran {$locked->displayNumber()} diubah dari {$from->label()} menjadi {$target->label()}.",
                $request,
            );

            $this->notifier->notify(
                $locked,
                'registration.'.$target->value,
                $this->notificationTitle($target),
                $this->notificationMessage($locked, $target, $notes),
            );

            return $locked;
        });
    }

    public function withdraw(Registration $registration, ?string $reason, User $actor, Request $request): Registration
    {
        return DB::transaction(function () use ($registration, $reason, $actor, $request): Registration {
            /** @var Registration $locked */
            $locked = Registration::query()->whereKey($registration->getKey())->lockForUpdate()->firstOrFail();
            $from = $locked->status;

            if (! $from->canTransitionTo(RegistrationStatus::Withdrawn)) {
                throw ValidationException::withMessages([
                    'status' => "Pendaftaran dengan status {$from->label()} tidak dapat ditarik.",
                ]);
            }

            $reason = $this->nullable($reason);

            if ($reason === null) {
                throw ValidationException::withMessages([
                    'reason' => 'Alasan pembatalan wajib diisi.',
                ]);
            }

            $locked->forceFill([
                'status' => RegistrationStatus::Withdrawn,
                'withdrawn_at' => now(),
                'withdrawal_reason' => $reason,
                'updated_by' => $actor->getKey(),
            ])->save();

            $this->recordHistory($locked, $from, RegistrationStatus::Withdrawn, $reason, $actor);

            $this->audit->record(
                $actor,
                'registration.withdrawn',
                $locked,
                ['status' => $from->value],
                ['status' => RegistrationStatus::Withdrawn->value, 'reason' => $reason],
                "Pendaftaran {$locked->displayNumber()} ditarik oleh Asesi.",
                $request,
            );

            $this->notifier->notify(
                $locked,
                'registration.withdrawn',
                'Pendaftaran ditarik',
                "Pendaftaran {$locked->displayNumber()} telah ditarik.",
            );

            return $locked;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{scheme: Scheme, mitra: Mitra, tuk: Tuk, scheme_version_id: int|null}
     */
    public function validateSelection(array $data): array
    {
        $scheme = Scheme::query()->published()->whereKey($data['scheme_id'] ?? 0)->first();

        if (! $scheme) {
            throw ValidationException::withMessages([
                'scheme_id' => 'Skema yang dipilih tidak tersedia untuk pendaftaran.',
            ]);
        }

        $mitra = Mitra::query()
            ->whereKey($data['mitra_id'] ?? 0)
            ->where('status', MitraStatus::Active)
            ->where('is_active', true)
            ->first();

        if (! $mitra) {
            throw ValidationException::withMessages([
                'mitra_id' => 'Mitra yang dipilih tidak aktif atau tidak tersedia.',
            ]);
        }

        $tuk = Tuk::query()
            ->whereKey($data['tuk_id'] ?? 0)
            ->where('mitra_id', $mitra->getKey())
            ->where('status', TukStatus::Active)
            ->where('is_active', true)
            ->first();

        if (! $tuk) {
            throw ValidationException::withMessages([
                'tuk_id' => 'TUK yang dipilih tidak aktif atau bukan milik Mitra terpilih.',
            ]);
        }

        return [
            'scheme' => $scheme,
            'mitra' => $mitra,
            'tuk' => $tuk,
            'scheme_version_id' => $scheme->currentVersion()->value('id'),
        ];
    }

    private function recordHistory(
        Registration $registration,
        RegistrationStatus $from,
        RegistrationStatus $to,
        ?string $notes,
        User $actor,
    ): void {
        RegistrationStatusHistory::create([
            'registration_id' => $registration->getKey(),
            'from_status' => $from,
            'to_status' => $to,
            'notes' => $notes,
            'changed_by' => $actor->getKey(),
        ]);
    }

    private function sourceFor(User $actor): string
    {
        return match (true) {
            $actor->hasRole(UserRole::AdminMitra->value) => 'admin_mitra',
            $actor->hasAnyRole([UserRole::AdminLsp->value, UserRole::Superadmin->value]) => 'admin_lsp',
            default => 'self',
        };
    }

    private function notificationTitle(RegistrationStatus $status): string
    {
        return match ($status) {
            RegistrationStatus::UnderReview => 'Pendaftaran sedang ditinjau',
            RegistrationStatus::Revision => 'Pendaftaran memerlukan revisi',
            RegistrationStatus::Verified => 'Pendaftaran terverifikasi',
            RegistrationStatus::Rejected => 'Pendaftaran ditolak',
            RegistrationStatus::Withdrawn => 'Pendaftaran ditarik',
            default => 'Pembaruan status pendaftaran',
        };
    }

    private function notificationMessage(Registration $registration, RegistrationStatus $status, ?string $notes): string
    {
        $message = "Status pendaftaran {$registration->displayNumber()} menjadi {$status->label()}.";

        return $notes ? $message.' Catatan: '.$notes : $message;
    }

    private function isUniqueViolation(QueryException $exception): bool
    {
        return (string) $exception->getCode() === '23505'
            || str_contains(strtolower($exception->getMessage()), 'duplicate key');
    }

    /**
     * @return array<string, mixed>
     */
    private function auditValues(Registration $registration): array
    {
        return [
            'registration_number' => $registration->registration_number,
            'applicant_id' => $registration->applicant_id,
            'scheme_id' => $registration->scheme_id,
            'scheme_version_id' => $registration->scheme_version_id,
            'mitra_id' => $registration->mitra_id,
            'tuk_id' => $registration->tuk_id,
            'status' => $registration->status->value,
            'source' => $registration->source,
            'notes' => $registration->notes,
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
