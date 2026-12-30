<?php

namespace App\Modules\SchemeManagement\Services;

use App\Enums\SchemeStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\SchemeManagement\Models\SchemeVersion;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SchemeManagementService
{
    /**
     * Field identitas yang tidak boleh ditimpa ketika skema sudah dipakai
     * dalam transaksi sertifikasi. Perubahan harus melalui versi baru.
     *
     * @var list<string>
     */
    private const PROTECTED_FIELDS = [
        'code',
        'name',
        'type',
        'description',
        'requirements',
        'document_number',
        'effective_from',
        'effective_until',
        'review_date',
    ];

    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor, Request $request): Scheme
    {
        try {
            return DB::transaction(function () use ($data, $actor, $request): Scheme {
                $attributes = $this->attributes($data);
                $attributes['version'] = $this->resolveVersion($data['version'] ?? null);
                $attributes['status'] = SchemeStatus::Draft;
                $attributes['is_active'] = false;
                $attributes['published_at'] = null;

                $scheme = Scheme::create($attributes);

                $scheme->versions()->create($this->versionPayload($scheme, [
                    'version' => $scheme->version,
                    'change_reason' => 'Versi awal saat skema dibuat.',
                    'created_by' => $actor->getKey(),
                    'is_current' => true,
                ]));

                $this->audit->record(
                    $actor,
                    'scheme.created',
                    $scheme,
                    null,
                    $this->auditValues($scheme),
                    "Skema {$scheme->name} dibuat dengan status draft.",
                    $request,
                );

                return $scheme;
            });
        } catch (QueryException $exception) {
            throw ValidationException::withMessages([
                'code' => 'Kode skema sudah digunakan. Periksa kembali data skema.',
            ])->setPrevious($exception);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Scheme $scheme, array $data, User $actor, Request $request): Scheme
    {
        $oldValues = $this->auditValues($scheme);
        $attributes = $this->attributes($data);

        if ($scheme->hasOperationalHistory()) {
            $changed = $this->protectedChanges($scheme, $attributes);

            if ($changed !== []) {
                throw ValidationException::withMessages([
                    $changed[0] => 'Skema sudah digunakan dalam transaksi sertifikasi. Perubahan identitas harus melalui pembuatan versi baru agar rekaman lama tidak berubah.',
                ]);
            }
        }

        try {
            return DB::transaction(function () use ($scheme, $attributes, $actor, $request, $oldValues): Scheme {
                // Status, versi, dan publikasi hanya berubah melalui aksi resmi.
                unset($attributes['status'], $attributes['version'], $attributes['published_at']);

                $scheme->fill($attributes)->save();

                $this->syncCurrentVersion($scheme, $actor);

                $this->audit->record(
                    $actor,
                    'scheme.updated',
                    $scheme,
                    $oldValues,
                    $this->auditValues($scheme->fresh()),
                    "Data skema {$scheme->name} diperbarui.",
                    $request,
                );

                return $scheme;
            });
        } catch (QueryException $exception) {
            throw ValidationException::withMessages([
                'code' => 'Kode skema sudah digunakan. Periksa kembali data skema.',
            ])->setPrevious($exception);
        }
    }

    public function changeStatus(
        Scheme $scheme,
        SchemeStatus $target,
        ?string $reason,
        User $actor,
        Request $request,
    ): Scheme {
        $current = $scheme->status;
        $superadminBypass = $actor->hasRole(UserRole::Superadmin->value);

        if (! $current->canTransitionTo($target, $superadminBypass)) {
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

        if ($target === SchemeStatus::Active
            && $scheme->effective_until !== null
            && $scheme->effective_until->isPast()
            && ! $scheme->effective_until->isToday()) {
            throw ValidationException::withMessages([
                'status' => 'Skema tidak dapat diaktifkan karena tanggal berlakunya sudah berakhir. Perbarui masa berlaku melalui versi baru.',
            ]);
        }

        $oldValues = [
            'status' => $current->value,
            'is_active' => $scheme->is_active,
        ];

        return DB::transaction(function () use ($scheme, $target, $reason, $actor, $request, $oldValues, $current): Scheme {
            $attributes = [
                'status' => $target,
                'is_active' => $target->isOperational(),
            ];

            if ($target === SchemeStatus::PendingVerification) {
                $attributes['submitted_at'] = now();
                $attributes['verified_at'] = null;
                $attributes['verified_by'] = null;
            }

            if ($target === SchemeStatus::Active) {
                $attributes['verified_at'] = now();
                $attributes['verified_by'] = $actor->getKey();
                $attributes['published_at'] = $scheme->published_at ?? now();
            }

            if (in_array($target, [SchemeStatus::NeedsRevision, SchemeStatus::Suspended], true)) {
                $attributes['verified_at'] = now();
                $attributes['verified_by'] = $actor->getKey();
            }

            $scheme->forceFill($attributes)->save();

            if ($target === SchemeStatus::Active) {
                $scheme->currentVersion()->update([
                    'published_at' => $scheme->published_at,
                ]);
            }

            $summary = "Status skema {$scheme->name} diubah dari {$current->label()} menjadi {$target->label()}.";

            if ($reason !== '') {
                $summary .= " Alasan: {$reason}.";
            }

            $this->audit->record(
                $actor,
                'scheme.status_changed',
                $scheme,
                $oldValues,
                [
                    'status' => $target->value,
                    'is_active' => $target->isOperational(),
                    'reason' => $reason !== '' ? $reason : null,
                ],
                $summary,
                $request,
            );

            return $scheme;
        });
    }

    /**
     * Buat snapshot versi baru tanpa menimpa riwayat versi lama. Status tidak
     * pernah diaktifkan otomatis; versi baru wajib melalui verifikasi ulang.
     *
     * @param  array<string, mixed>  $data
     */
    public function createVersion(Scheme $scheme, array $data, User $actor, Request $request): SchemeVersion
    {
        return DB::transaction(function () use ($scheme, $data, $actor, $request): SchemeVersion {
            $locked = Scheme::query()->whereKey($scheme->getKey())->lockForUpdate()->firstOrFail();
            $oldVersion = $locked->version;
            $oldStatus = $locked->status;

            $locked->versions()->where('is_current', true)->update([
                'is_current' => false,
                'superseded_at' => now(),
            ]);

            $attributes = $this->attributes($data);
            $attributes['version'] = trim((string) $data['version']);

            $version = $locked->versions()->create($this->versionPayload($locked, [
                'version' => $attributes['version'],
                'code' => $locked->code,
                'name' => $attributes['name'] ?? $locked->name,
                'type' => $attributes['type'] ?? $locked->type,
                'description' => $attributes['description'] ?? $locked->description,
                'requirements' => $attributes['requirements'] ?? $locked->requirements,
                'document_number' => $attributes['document_number'] ?? $locked->document_number,
                'effective_from' => $attributes['effective_from'] ?? $locked->effective_from,
                'effective_until' => $attributes['effective_until'] ?? $locked->effective_until,
                'review_date' => $attributes['review_date'] ?? $locked->review_date,
                'change_reason' => trim((string) $data['reason']),
                'created_by' => $actor->getKey(),
                'is_current' => true,
            ]));

            $targetStatus = in_array($oldStatus, [
                SchemeStatus::Active,
                SchemeStatus::Suspended,
                SchemeStatus::Expired,
                SchemeStatus::Inactive,
            ], true)
                ? SchemeStatus::PendingVerification
                : SchemeStatus::Draft;

            $locked->forceFill([
                'code' => $version->code,
                'name' => $version->name,
                'type' => $version->type,
                'description' => $version->description,
                'requirements' => $version->requirements,
                'document_number' => $version->document_number,
                'effective_from' => $version->effective_from,
                'effective_until' => $version->effective_until,
                'review_date' => $version->review_date,
                'version' => $version->version,
                'status' => $targetStatus,
                'is_active' => false,
                'published_at' => null,
                'submitted_at' => $targetStatus === SchemeStatus::PendingVerification ? now() : null,
                'verified_at' => null,
                'verified_by' => null,
            ])->save();

            $this->audit->record(
                $actor,
                'scheme.version_created',
                $locked,
                ['version' => $oldVersion, 'status' => $oldStatus->value],
                [
                    'version' => $version->version,
                    'status' => $targetStatus->value,
                    'reason' => $version->change_reason,
                ],
                "Versi skema {$locked->name} diubah dari {$oldVersion} menjadi {$version->version}. Verifikasi ulang diperlukan.",
                $request,
            );

            $scheme->refresh();

            return $version;
        });
    }

    public function archive(Scheme $scheme, User $actor, Request $request): void
    {
        if ($scheme->hasOperationalHistory() || $scheme->hasReferenceDependencies()) {
            throw ValidationException::withMessages([
                'scheme' => 'Skema yang sudah digunakan atau memiliki relasi referensi tidak boleh dihapus. Gunakan status nonaktif/arsip.',
            ]);
        }

        $snapshot = $this->auditValues($scheme);

        DB::transaction(function () use ($scheme, $actor, $request, $snapshot): void {
            $scheme->delete();

            $this->audit->record(
                $actor,
                'scheme.archived',
                $scheme,
                $snapshot,
                null,
                "Skema {$snapshot['name']} diarsipkan (soft delete).",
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
            'code' => strtoupper(trim((string) ($data['code'] ?? ''))),
            'name' => trim((string) ($data['name'] ?? '')),
            'type' => $this->nullableString($data['type'] ?? null),
            'description' => $this->nullableString($data['description'] ?? null),
            'requirements' => $this->nullableString($data['requirements'] ?? null),
            'document_number' => $this->nullableString($data['document_number'] ?? null),
            'effective_from' => $data['effective_from'] ?? null,
            'effective_until' => $data['effective_until'] ?? null,
            'review_date' => $data['review_date'] ?? null,
            'notes' => $this->nullableString($data['notes'] ?? null),
        ];
    }

    private function resolveVersion(?string $version): string
    {
        $version = trim((string) $version);

        return $version !== '' ? $version : '1.0';
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * @param  array<string, mixed>  $schemeAttributes
     * @return array<string, mixed>
     */
    private function versionPayload(Scheme $scheme, array $schemeAttributes): array
    {
        return array_merge([
            'scheme_id' => $scheme->getKey(),
            'code' => $scheme->code,
            'name' => $scheme->name,
            'type' => $scheme->type,
            'description' => $scheme->description,
            'requirements' => $scheme->requirements,
            'document_number' => $scheme->document_number,
            'effective_from' => $scheme->effective_from,
            'effective_until' => $scheme->effective_until,
            'review_date' => $scheme->review_date,
        ], $schemeAttributes);
    }

    private function syncCurrentVersion(Scheme $scheme, User $actor): void
    {
        $version = $scheme->currentVersion()->first();

        if ($version) {
            $version->fill($this->versionPayload($scheme, []))->save();

            return;
        }

        $scheme->versions()->create($this->versionPayload($scheme, [
            'version' => $scheme->version,
            'change_reason' => 'Snapshot versi saat data skema diperbarui.',
            'created_by' => $actor->getKey(),
            'is_current' => true,
        ]));
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return list<string>
     */
    private function protectedChanges(Scheme $scheme, array $attributes): array
    {
        $changed = [];

        foreach (self::PROTECTED_FIELDS as $field) {
            $current = $scheme->{$field};

            if ($current instanceof \DateTimeInterface) {
                $current = $current->format('Y-m-d');
            }

            $incoming = $attributes[$field] ?? null;

            if ($incoming instanceof \DateTimeInterface) {
                $incoming = $incoming->format('Y-m-d');
            }

            if ((string) ($current ?? '') !== (string) ($incoming ?? '')) {
                $changed[] = $field;
            }
        }

        return $changed;
    }

    /**
     * @return array<string, mixed>
     */
    private function auditValues(Scheme $scheme): array
    {
        return [
            'code' => $scheme->code,
            'name' => $scheme->name,
            'type' => $scheme->type,
            'description' => $scheme->description,
            'requirements' => $scheme->requirements,
            'document_number' => $scheme->document_number,
            'version' => $scheme->version,
            'status' => $scheme->status?->value,
            'effective_from' => $scheme->effective_from?->format('Y-m-d'),
            'effective_until' => $scheme->effective_until?->format('Y-m-d'),
            'review_date' => $scheme->review_date?->format('Y-m-d'),
            'is_active' => $scheme->is_active,
            'published_at' => $scheme->published_at?->toIso8601String(),
            'notes' => $scheme->notes,
        ];
    }
}
