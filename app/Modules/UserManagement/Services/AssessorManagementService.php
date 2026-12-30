<?php

namespace App\Modules\UserManagement\Services;

use App\Enums\AssessorStatus;
use App\Models\User;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Models\Assessor;
use App\Modules\UserManagement\Models\AssessorQualification;
use App\Modules\UserManagement\Models\AssessorScheme;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssessorManagementService
{
    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor, Request $request): Assessor
    {
        try {
            return DB::transaction(function () use ($data, $actor, $request): Assessor {
                $attributes = $this->attributes($data);
                $attributes['status'] = AssessorStatus::tryFrom((string) ($data['status'] ?? '')) ?? AssessorStatus::Active;
                $attributes['is_active'] = $attributes['status']->isOperational();

                $this->ensureTukMatchesMitra($attributes);

                $assessor = Assessor::create($attributes);

                $this->audit->record(
                    $actor,
                    'assessor.created',
                    $assessor,
                    null,
                    $this->auditValues($assessor),
                    "Asesor {$assessor->name} dibuat.",
                    $request,
                );

                return $assessor;
            });
        } catch (QueryException $exception) {
            throw ValidationException::withMessages([
                'registration_number' => 'Nomor registrasi atau nomor identitas asesor sudah digunakan.',
            ])->setPrevious($exception);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Assessor $assessor, array $data, User $actor, Request $request): Assessor
    {
        $oldValues = $this->auditValues($assessor);

        try {
            return DB::transaction(function () use ($assessor, $data, $actor, $request, $oldValues): Assessor {
                $attributes = $this->attributes($data);

                // Status hanya berubah melalui aksi transisi resmi agar alasan
                // dan audit trail tidak dapat dilewati lewat form edit profil.
                $attributes['status'] = $assessor->status;
                $attributes['is_active'] = $assessor->status->isOperational();

                $this->ensureTukMatchesMitra($attributes);

                $assessor->fill($attributes)->save();

                $this->audit->record(
                    $actor,
                    'assessor.updated',
                    $assessor,
                    $oldValues,
                    $this->auditValues($assessor->fresh()),
                    "Data asesor {$assessor->name} diperbarui.",
                    $request,
                );

                return $assessor;
            });
        } catch (QueryException $exception) {
            throw ValidationException::withMessages([
                'registration_number' => 'Nomor registrasi atau nomor identitas asesor sudah digunakan.',
            ])->setPrevious($exception);
        }
    }

    public function changeStatus(
        Assessor $assessor,
        AssessorStatus $target,
        ?string $reason,
        User $actor,
        Request $request,
    ): Assessor {
        $current = $assessor->status;

        if (! $current->canTransitionTo($target)) {
            throw ValidationException::withMessages([
                'status' => "Transisi status dari {$current->label()} ke {$target->label()} tidak diizinkan.",
            ]);
        }

        $reason = trim((string) $reason);

        if ($target->requiresReason() && $reason === '') {
            throw ValidationException::withMessages([
                'reason' => "Alasan wajib diisi untuk status {$target->label()}.",
            ]);
        }

        $oldValues = [
            'status' => $current->value,
            'is_active' => $assessor->is_active,
        ];

        return DB::transaction(function () use ($assessor, $target, $reason, $actor, $request, $oldValues, $current): Assessor {
            $assessor->forceFill([
                'status' => $target,
                'is_active' => $target->isOperational(),
            ])->save();

            $summary = "Status asesor {$assessor->name} diubah dari {$current->label()} menjadi {$target->label()}.";

            if ($reason !== '') {
                $summary .= " Alasan: {$reason}.";
            }

            $this->audit->record(
                $actor,
                'assessor.status_changed',
                $assessor,
                $oldValues,
                [
                    'status' => $target->value,
                    'is_active' => $target->isOperational(),
                    'reason' => $reason !== '' ? $reason : null,
                ],
                $summary,
                $request,
            );

            return $assessor;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createQualification(
        Assessor $assessor,
        array $data,
        User $actor,
        Request $request,
    ): AssessorQualification {
        return DB::transaction(function () use ($assessor, $data, $actor, $request): AssessorQualification {
            $qualification = $assessor->qualifications()->create($this->qualificationAttributes($data));

            $this->audit->record(
                $actor,
                'assessor.qualification_created',
                $assessor,
                null,
                $this->qualificationAuditValues($qualification),
                "Kualifikasi {$qualification->name} ditambahkan untuk asesor {$assessor->name}.",
                $request,
            );

            return $qualification;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateQualification(
        Assessor $assessor,
        AssessorQualification $qualification,
        array $data,
        User $actor,
        Request $request,
    ): AssessorQualification {
        $oldValues = $this->qualificationAuditValues($qualification);

        return DB::transaction(function () use ($assessor, $qualification, $data, $actor, $request, $oldValues): AssessorQualification {
            $qualification->fill($this->qualificationAttributes($data))->save();

            $this->audit->record(
                $actor,
                'assessor.qualification_updated',
                $assessor,
                $oldValues,
                $this->qualificationAuditValues($qualification->fresh()),
                "Kualifikasi {$qualification->name} pada asesor {$assessor->name} diperbarui.",
                $request,
            );

            return $qualification;
        });
    }

    public function deleteQualification(
        Assessor $assessor,
        AssessorQualification $qualification,
        User $actor,
        Request $request,
    ): void {
        $snapshot = $this->qualificationAuditValues($qualification);

        DB::transaction(function () use ($assessor, $qualification, $actor, $request, $snapshot): void {
            $qualification->delete();

            $this->audit->record(
                $actor,
                'assessor.qualification_deleted',
                $assessor,
                $snapshot,
                null,
                "Kualifikasi {$snapshot['name']} dihapus dari asesor {$assessor->name}.",
                $request,
            );
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function authorizeScheme(
        Assessor $assessor,
        array $data,
        User $actor,
        Request $request,
    ): AssessorScheme {
        return DB::transaction(function () use ($assessor, $data, $actor, $request): AssessorScheme {
            $scheme = Scheme::query()->whereKey($data['scheme_id'])->firstOrFail();

            $authorization = $assessor->assessorSchemes()->create([
                'scheme_id' => $scheme->getKey(),
                'assigned_at' => $data['assigned_at'] ?? now()->toDateString(),
                'expires_at' => $data['expires_at'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            $this->audit->record(
                $actor,
                'assessor.scheme_authorized',
                $assessor,
                null,
                $this->schemeAuditValues($authorization, $scheme),
                "Kewenangan skema {$scheme->name} diberikan kepada asesor {$assessor->name}.",
                $request,
            );

            return $authorization;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateScheme(
        Assessor $assessor,
        AssessorScheme $authorization,
        array $data,
        User $actor,
        Request $request,
    ): AssessorScheme {
        $oldScheme = $authorization->scheme;
        $oldValues = $this->schemeAuditValues($authorization, $oldScheme);

        return DB::transaction(function () use ($assessor, $authorization, $data, $actor, $request, $oldValues): AssessorScheme {
            $scheme = Scheme::query()->whereKey($data['scheme_id'])->firstOrFail();

            $authorization->fill([
                'scheme_id' => $scheme->getKey(),
                'assigned_at' => $data['assigned_at'] ?? $authorization->assigned_at,
                'expires_at' => $data['expires_at'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? $authorization->is_active),
            ])->save();

            $this->audit->record(
                $actor,
                'assessor.scheme_updated',
                $assessor,
                $oldValues,
                $this->schemeAuditValues($authorization->fresh(), $scheme),
                "Kewenangan skema asesor {$assessor->name} diperbarui.",
                $request,
            );

            return $authorization;
        });
    }

    public function deactivateScheme(
        Assessor $assessor,
        AssessorScheme $authorization,
        User $actor,
        Request $request,
    ): AssessorScheme {
        $scheme = $authorization->scheme;
        $oldValues = $this->schemeAuditValues($authorization, $scheme);

        return DB::transaction(function () use ($assessor, $authorization, $actor, $request, $oldValues, $scheme): AssessorScheme {
            $authorization->forceFill(['is_active' => false])->save();

            $this->audit->record(
                $actor,
                'assessor.scheme_deactivated',
                $assessor,
                $oldValues,
                $this->schemeAuditValues($authorization->fresh(), $scheme),
                "Kewenangan skema {$scheme?->name} untuk asesor {$assessor->name} dinonaktifkan.",
                $request,
            );

            return $authorization;
        });
    }

    public function archive(Assessor $assessor, User $actor, Request $request): void
    {
        $snapshot = $this->auditValues($assessor);

        DB::transaction(function () use ($assessor, $actor, $request, $snapshot): void {
            $assessor->delete();

            $this->audit->record(
                $actor,
                'assessor.archived',
                $assessor,
                $snapshot,
                null,
                "Asesor {$snapshot['name']} diarsipkan (soft delete).",
                $request,
            );
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        return [
            'user_id' => $this->nullableInteger($data['user_id'] ?? null),
            'mitra_id' => $this->nullableInteger($data['mitra_id'] ?? null),
            'tuk_id' => $this->nullableInteger($data['tuk_id'] ?? null),
            'registration_number' => strtoupper(trim((string) $data['registration_number'])),
            'name' => trim((string) $data['name']),
            'title' => $this->nullableString($data['title'] ?? null),
            'competency_field' => $this->nullableString($data['competency_field'] ?? null),
            'email' => $this->nullableString($data['email'] ?? null, true),
            'phone' => $this->nullableString($data['phone'] ?? null),
            'national_id' => $this->nullableString($data['national_id'] ?? null),
            'address' => $this->nullableString($data['address'] ?? null),
            'certificate_number' => $this->nullableString($data['certificate_number'] ?? null),
            'certified_at' => $data['certified_at'] ?? null,
            'certificate_expires_at' => $data['certificate_expires_at'] ?? null,
            'notes' => $this->nullableString($data['notes'] ?? null),
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function ensureTukMatchesMitra(array &$attributes): void
    {
        if (! $attributes['tuk_id']) {
            return;
        }

        $tuk = Tuk::query()->whereKey($attributes['tuk_id'])->first();

        if (! $tuk) {
            throw ValidationException::withMessages([
                'tuk_id' => 'TUK yang dipilih tidak valid.',
            ]);
        }

        if ($attributes['mitra_id'] && $tuk->mitra_id !== $attributes['mitra_id']) {
            throw ValidationException::withMessages([
                'tuk_id' => 'TUK yang dipilih bukan milik mitra yang ditentukan.',
            ]);
        }

        if (! $attributes['mitra_id']) {
            $attributes['mitra_id'] = $tuk->mitra_id;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function qualificationAttributes(array $data): array
    {
        return [
            'type' => (string) $data['type'],
            'name' => trim((string) $data['name']),
            'document_number' => $this->nullableString($data['document_number'] ?? null),
            'issuer' => $this->nullableString($data['issuer'] ?? null),
            'issued_at' => $data['issued_at'] ?? null,
            'expires_at' => $data['expires_at'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'notes' => $this->nullableString($data['notes'] ?? null),
        ];
    }

    private function nullableInteger(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }

    private function nullableString(mixed $value, bool $lowercase = false): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        return $lowercase ? strtolower($value) : $value;
    }

    /**
     * @return array<string, mixed>
     */
    private function auditValues(Assessor $assessor): array
    {
        return [
            'user_id' => $assessor->user_id,
            'mitra_id' => $assessor->mitra_id,
            'tuk_id' => $assessor->tuk_id,
            'registration_number' => $assessor->registration_number,
            'name' => $assessor->name,
            'title' => $assessor->title,
            'competency_field' => $assessor->competency_field,
            'email' => $assessor->email,
            'phone' => $assessor->phone,
            'national_id' => $assessor->national_id,
            'address' => $assessor->address,
            'certificate_number' => $assessor->certificate_number,
            'certified_at' => $assessor->certified_at?->format('Y-m-d'),
            'certificate_expires_at' => $assessor->certificate_expires_at?->format('Y-m-d'),
            'status' => $assessor->status?->value,
            'is_active' => $assessor->is_active,
            'notes' => $assessor->notes,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function qualificationAuditValues(AssessorQualification $qualification): array
    {
        return [
            'qualification_id' => $qualification->getKey(),
            'type' => $qualification->type,
            'name' => $qualification->name,
            'document_number' => $qualification->document_number,
            'issuer' => $qualification->issuer,
            'issued_at' => $qualification->issued_at?->format('Y-m-d'),
            'expires_at' => $qualification->expires_at?->format('Y-m-d'),
            'is_active' => $qualification->is_active,
            'notes' => $qualification->notes,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function schemeAuditValues(AssessorScheme $authorization, ?Scheme $scheme): array
    {
        return [
            'scheme_id' => $authorization->scheme_id,
            'scheme_name' => $scheme?->name,
            'assigned_at' => $authorization->assigned_at?->format('Y-m-d'),
            'expires_at' => $authorization->expires_at?->format('Y-m-d'),
            'is_active' => $authorization->is_active,
        ];
    }
}
