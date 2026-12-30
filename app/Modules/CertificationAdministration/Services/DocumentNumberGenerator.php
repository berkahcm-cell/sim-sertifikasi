<?php

namespace App\Modules\CertificationAdministration\Services;

use App\Models\User;
use App\Modules\ApplicationSettings\Services\ApplicationSettingsService;
use App\Modules\CertificationAdministration\Models\AssessmentAdminDocument;
use App\Modules\CertificationAdministration\Models\AssessmentAdminNumberSequence;
use App\Modules\CertificationAdministration\Support\DocumentType;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Generator nomor dokumen administrasi dengan transaksi PostgreSQL dan
 * advisory lock per jenis+periode, ditambah unique index sebagai pengaman.
 */
final class DocumentNumberGenerator
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly ApplicationSettingsService $settings,
    ) {}

    public function generate(DocumentType $type, User $actor, ?string $period = null, ?Request $request = null): string
    {
        $appNumbering = $this->settings->numbering();
        $period ??= now(config('sim_serti.assessment_admin.timezone', 'Asia/Jakarta'))->format('Y');
        $maxRetries = max(1, (int) config('sim_serti.assessment_admin.numbering.max_retries', 5));

        for ($attempt = 0; $attempt < $maxRetries; $attempt++) {
            try {
                return DB::transaction(function () use ($type, $period, $appNumbering): string {
                    $key = 'assessment_admin_number:'.$type->value.':'.$period;

                    if (DB::connection()->getDriverName() === 'pgsql') {
                        DB::selectOne('SELECT pg_advisory_xact_lock(hashtext(?)) AS locked', [$key]);
                    }

                    $row = AssessmentAdminNumberSequence::query()
                        ->where('document_type', $type->value)
                        ->where('period', $period)
                        ->lockForUpdate()
                        ->first();

                    if ($row === null) {
                        $row = AssessmentAdminNumberSequence::create([
                            'document_type' => $type->value,
                            'period' => $period,
                            'prefix' => $type->defaultPrefix(),
                            'format' => (string) ($appNumbering['assessment_admin_number_format'] ?: $type->defaultFormat()),
                            'sequence' => 0,
                            'sequence_length' => max(1, (int) $appNumbering['assessment_admin_sequence_length']),
                            'organization_code' => (string) ($appNumbering['assessment_admin_organization_code'] ?: 'KOM'),
                        ]);
                        $row = AssessmentAdminNumberSequence::query()->whereKey($row->getKey())->lockForUpdate()->firstOrFail();
                    }

                    $row->sequence = (int) $row->sequence + 1;
                    $row->last_generated_at = now();
                    $row->save();

                    $number = $this->format(
                        (string) $row->format,
                        (string) $row->prefix,
                        (string) $row->organization_code,
                        $period,
                        (int) $row->sequence,
                        max(1, (int) $row->sequence_length),
                    );

                    if (AssessmentAdminDocument::query()->where('document_number', $number)->exists()) {
                        // Format kustom dapat bertabrakan dengan dokumen lain; coba nomor berikutnya.
                        do {
                            $row->sequence = (int) $row->sequence + 1;
                            $row->save();
                            $number = $this->format(
                                (string) $row->format,
                                (string) $row->prefix,
                                (string) $row->organization_code,
                                $period,
                                (int) $row->sequence,
                                max(1, (int) $row->sequence_length),
                            );
                        } while (AssessmentAdminDocument::query()->where('document_number', $number)->exists());
                    }

                    return $number;
                });
            } catch (UniqueConstraintViolationException $exception) {
                if ($attempt === $maxRetries - 1) {
                    throw $exception;
                }
                usleep(20000 * ($attempt + 1));
            }
        }

        throw new \RuntimeException('Gagal membuat nomor dokumen unik.');
    }

    /**
     * Konfigurasi penomoran per jenis/periode. Hanya Superadmin/Admin LSP.
     *
     * @param  array{prefix: string, format: string, sequence: int, sequence_length: int, organization_code: string}  $data
     */
    public function configure(string $documentType, string $period, array $data, User $actor, ?Request $request = null): AssessmentAdminNumberSequence
    {
        $type = DocumentType::tryFrom($documentType);

        if ($type === null) {
            throw ValidationException::withMessages(['document_type' => 'Jenis dokumen tidak dikenal.']);
        }

        if (! in_array($period, [now()->format('Y'), (string) ((int) now()->format('Y') + 1), (string) ((int) now()->format('Y') - 1)], true)) {
            if (! preg_match('/^\d{4}$/', $period)) {
                throw ValidationException::withMessages(['period' => 'Periode tahun harus 4 digit.']);
            }
        }

        if (! preg_match('/^[A-Za-z0-9_\-\/\.]{1,30}$/', $data['prefix'])) {
            throw ValidationException::withMessages(['prefix' => 'Prefix hanya huruf, angka, garis miring, titik, atau tanda hubung.']);
        }

        $allowedTokens = ['{prefix}', '{org}', '{year}', '{period}', '{sequence}'];
        $stripped = str_replace($allowedTokens, '', $data['format']);
        if (preg_match('/[{}]/', $stripped) || ! str_contains($data['format'], '{sequence}') && ! str_contains($data['format'], '{prefix}')) {
            throw ValidationException::withMessages(['format' => 'Format harus memakai token {prefix}, {org}, {year}/{period}, dan {sequence}.']);
        }

        if (str_contains($data['format'], '{sequence}') === false) {
            throw ValidationException::withMessages(['format' => 'Format wajib memuat token {sequence}.']);
        }

        return DB::transaction(function () use ($type, $period, $data, $actor, $request): AssessmentAdminNumberSequence {
            $key = 'assessment_admin_number_config:'.$type->value.':'.$period;

            if (DB::connection()->getDriverName() === 'pgsql') {
                DB::selectOne('SELECT pg_advisory_xact_lock(hashtext(?)) AS locked', [$key]);
            }

            $sequence = AssessmentAdminNumberSequence::query()
                ->where('document_type', $type->value)
                ->where('period', $period)
                ->lockForUpdate()
                ->first();

            $old = $sequence?->only(['prefix', 'format', 'sequence', 'sequence_length', 'organization_code']);

            if ($sequence === null) {
                $sequence = new AssessmentAdminNumberSequence([
                    'document_type' => $type->value,
                    'period' => $period,
                ]);
            }

            $sequence->fill([
                'prefix' => $data['prefix'],
                'format' => $data['format'],
                'sequence' => max(0, (int) $data['sequence']),
                'sequence_length' => max(1, min(10, (int) $data['sequence_length'])),
                'organization_code' => $data['organization_code'],
                'updated_by' => $actor->getKey(),
            ])->save();

            $this->audit->record($actor, 'assessment_admin.numbering_updated', $sequence, $old, $sequence->only(['prefix', 'format', 'sequence', 'sequence_length', 'organization_code']), 'Memperbarui konfigurasi penomoran dokumen.', $request);

            return $sequence->refresh();
        });
    }

    public function format(string $format, string $prefix, string $org, string $period, int $sequence, int $length): string
    {
        $padded = str_pad((string) $sequence, $length, '0', STR_PAD_LEFT);

        return str_replace(
            ['{prefix}', '{org}', '{year}', '{period}', '{sequence}'],
            [$prefix, $org, $period, $period, $padded],
            $format,
        );
    }

    /** @return array<string, mixed> */
    public function defaults(): array
    {
        $appNumbering = $this->settings->numbering();
        $defaults = [];

        foreach (DocumentType::cases() as $type) {
            $defaults[$type->value] = [
                'label' => $type->label(),
                'prefix' => $type->defaultPrefix(),
                'format' => (string) ($appNumbering['assessment_admin_number_format'] ?: $type->defaultFormat()),
                'sequence_length' => max(1, (int) $appNumbering['assessment_admin_sequence_length']),
                'organization_code' => (string) ($appNumbering['assessment_admin_organization_code'] ?: 'KOM'),
            ];
        }

        return $defaults;
    }
}
