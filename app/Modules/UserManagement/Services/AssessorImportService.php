<?php

namespace App\Modules\UserManagement\Services;

use App\Enums\AssessorStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\UserManagement\Jobs\ProcessAssessorImportJob;
use App\Modules\UserManagement\Models\Assessor;
use App\Modules\UserManagement\Models\AssessorAuthorizationHistory;
use App\Modules\UserManagement\Models\AssessorImportBatch;
use App\Support\Import\ImportFileReader;
use App\Support\Import\TemplateWriter;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssessorImportService
{
    /** @var list<string> */
    public const TEMPLATE_FIELDS = [
        'registration_number', 'name', 'national_id', 'email', 'phone', 'address',
        'certificate_number', 'competency_field', 'schemes', 'authorization_start',
        'authorization_end', 'status', 'notes',
    ];

    /** @var list<string> */
    public const TEMPLATE_LABELS = [
        'Nomor Identitas Asesor', 'Nama Lengkap', 'NIK', 'Email', 'Nomor HP', 'Alamat',
        'Nomor Registrasi/Sertifikat', 'Bidang Kompetensi', 'Skema Sertifikasi',
        'Tanggal Mulai Otorisasi', 'Tanggal Akhir Otorisasi', 'Status', 'Keterangan',
    ];

    /** @var list<string> */
    private const REQUIRED_FIELDS = ['registration_number', 'name', 'email'];

    /** @var list<string> Kolom profil yang boleh diperbarui pada mode update terbatas. */
    public const LIMITED_UPDATE_FIELDS = ['email', 'phone', 'address', 'competency_field', 'notes'];

    /** @var array<string, string> */
    private const ALIASES = [
        'nomor_identitas_asesor' => 'registration_number', 'nomor_identitas' => 'registration_number',
        'no_identitas_asesor' => 'registration_number', 'registration_number' => 'registration_number',
        'nomor_registrasi_asesor' => 'registration_number', 'id_asesor' => 'registration_number',
        'nama' => 'name', 'nama_lengkap' => 'name', 'name' => 'name', 'nama_asesor' => 'name',
        'nik' => 'national_id', 'national_id' => 'national_id', 'nomor_induk_kependudukan' => 'national_id',
        'email' => 'email', 'e_mail' => 'email', 'surel' => 'email',
        'nomor_hp' => 'phone', 'no_hp' => 'phone', 'hp' => 'phone', 'phone' => 'phone',
        'telepon' => 'phone', 'nomor_telepon' => 'phone',
        'alamat' => 'address', 'address' => 'address', 'alamat_lengkap' => 'address',
        'nomor_registrasi_sertifikat' => 'certificate_number', 'nomor_registrasi' => 'certificate_number',
        'nomor_sertifikat' => 'certificate_number', 'certificate_number' => 'certificate_number',
        'no_sertifikat' => 'certificate_number', 'sertifikat' => 'certificate_number',
        'bidang_kompetensi' => 'competency_field', 'kompetensi' => 'competency_field',
        'competency_field' => 'competency_field', 'bidang_keahlian' => 'competency_field',
        'skema_sertifikasi' => 'schemes', 'skema' => 'schemes', 'schemes' => 'schemes', 'scheme' => 'schemes',
        'tanggal_mulai_otorisasi' => 'authorization_start', 'mulai_otorisasi' => 'authorization_start',
        'authorization_start' => 'authorization_start', 'tanggal_mulai' => 'authorization_start',
        'tanggal_akhir_otorisasi' => 'authorization_end', 'akhir_otorisasi' => 'authorization_end',
        'authorization_end' => 'authorization_end', 'tanggal_akhir' => 'authorization_end',
        'status' => 'status', 'status_asesor' => 'status',
        'keterangan' => 'notes', 'catatan' => 'notes', 'notes' => 'notes',
    ];

    public function __construct(
        private readonly AuditLogService $audit,
        private readonly AccountInvitationService $invitations,
        private readonly ImportFileReader $reader,
        private readonly TemplateWriter $templates,
    ) {}

    public function templateCsv(): string
    {
        return $this->templates->csv(self::TEMPLATE_LABELS);
    }

    public function templateXlsx(): string
    {
        return $this->templates->xlsx(self::TEMPLATE_LABELS);
    }

    /**
     * @param  array{mapping?: array<string, int|string>|null, mode?: string|null, create_account?: mixed}  $overrides
     * @return array{batch: AssessorImportBatch, rows: list<array<string, mixed>>, summary: array<string, mixed>, needs_mapping: bool, headers: list<string>, mapping: array<string, int>, detected_mapping: array<string, int>, mode: string}
     */
    public function preview(UploadedFile $file, User $actor, Request $request, array $overrides = []): array
    {
        $extension = $this->reader->validateUpload($file, (int) config('sim_serti.assessor_import_max_kb', 5120));
        $token = Str::random(48);
        $path = 'assessors/imports/'.$token.'.'.$extension;

        $stream = fopen($file->getRealPath(), 'rb');

        if ($stream === false) {
            throw ValidationException::withMessages(['file' => 'Berkas impor tidak dapat dibaca.']);
        }

        try {
            Storage::disk('local')->put($path, $stream);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        $localPath = Storage::disk('local')->path($path);
        $headers = $this->readHeaders($localPath, $extension);

        if ($headers === []) {
            Storage::disk('local')->delete($path);

            throw ValidationException::withMessages(['file' => 'Berkas impor kosong atau tidak memiliki baris header.']);
        }

        $detected = $this->autoMap($headers);
        $mapping = $this->normalizeMapping($overrides['mapping'] ?? $detected, count($headers));
        $requestedMode = $overrides['mode'] ?? null;
        $mode = in_array($requestedMode, ['add_only', 'update_limited'], true)
            ? $requestedMode
            : 'add_only';
        $createAccount = array_key_exists('create_account', $overrides)
            ? filter_var($overrides['create_account'], FILTER_VALIDATE_BOOLEAN)
            : true;

        $base = [
            'token' => $token,
            'user_id' => $actor->getKey(),
            'original_name' => basename((string) $file->getClientOriginalName()),
            'original_extension' => $extension,
            'mime_type' => $file->getMimeType(),
            'file_size' => (int) $file->getSize(),
            'disk' => 'local',
            'path' => $path,
            'mode' => $mode,
            'mapping' => $mapping,
            'options' => ['create_account' => $createAccount],
        ];

        if (! $this->hasRequiredMapping($mapping)) {
            $batch = AssessorImportBatch::create($base + [
                'status' => 'mapping',
                'total_rows' => 0,
                'errors' => [],
                'summary' => [
                    'total_rows' => 0,
                    'valid_rows' => 0,
                    'invalid_rows' => 0,
                    'needs_mapping' => true,
                ],
            ]);

            $this->audit->record(
                $actor,
                'assessor.import_mapping_required',
                $batch,
                null,
                ['batch_token' => $token, 'file_name' => $batch->original_name],
                'Berkas impor asesor memerlukan pemetaan kolom.',
                $request,
            );

            return [
                'batch' => $batch,
                'rows' => [],
                'summary' => $batch->summary,
                'needs_mapping' => true,
                'headers' => $headers,
                'mapping' => $mapping,
                'detected_mapping' => $detected,
                'mode' => $mode,
            ];
        }

        $analysis = $this->analyzeFile($localPath, $extension, $mapping, $mode);
        $batch = AssessorImportBatch::create($base + [
            'status' => 'preview',
            'total_rows' => $analysis['summary']['total_rows'],
            'error_rows' => $analysis['summary']['invalid_rows'],
            'errors' => $analysis['errors'],
            'summary' => array_merge($analysis['summary'], ['token' => $token]),
        ]);

        $this->audit->record(
            $actor,
            'assessor.import_previewed',
            $batch,
            null,
            [
                'batch_token' => $token,
                'file_name' => $batch->original_name,
                'total_rows' => $batch->total_rows,
                'valid_rows' => $analysis['summary']['valid_rows'],
                'mode' => $mode,
            ],
            'Pratinjau impor data asesor dibuat.',
            $request,
        );

        return [
            'batch' => $batch,
            'rows' => $analysis['rows'],
            'summary' => $batch->summary,
            'needs_mapping' => false,
            'headers' => $headers,
            'mapping' => $mapping,
            'detected_mapping' => $detected,
            'mode' => $mode,
        ];
    }

    /**
     * @param  array<string, int|string>  $mapping
     * @return array{batch: AssessorImportBatch, rows: list<array<string, mixed>>, summary: array<string, mixed>, needs_mapping: bool, headers: list<string>, mapping: array<string, int>, mode: string}
     */
    public function applyMapping(AssessorImportBatch $batch, array $mapping, ?string $mode, User $actor, Request $request): array
    {
        if ((int) $batch->user_id !== (int) $actor->getKey()) {
            abort(404);
        }

        if (! Storage::disk('local')->exists($batch->path)) {
            throw ValidationException::withMessages(['file' => 'Berkas impor tidak ditemukan pada penyimpanan privat.']);
        }

        $extension = $batch->original_extension ?: 'csv';
        $localPath = Storage::disk('local')->path($batch->path);
        $headers = $this->readHeaders($localPath, $extension);
        $normalized = $this->normalizeMapping($mapping, count($headers));
        $mode = in_array($mode, ['add_only', 'update_limited'], true) ? $mode : 'add_only';

        if (! $this->hasRequiredMapping($normalized)) {
            throw ValidationException::withMessages([
                'mapping' => 'Kolom wajib (nomor identitas asesor, nama, email) harus dipetakan.',
            ]);
        }

        $analysis = $this->analyzeFile($localPath, $extension, $normalized, $mode);

        $batch->forceFill([
            'status' => 'preview',
            'mode' => $mode,
            'mapping' => $normalized,
            'total_rows' => $analysis['summary']['total_rows'],
            'error_rows' => $analysis['summary']['invalid_rows'],
            'errors' => $analysis['errors'],
            'summary' => array_merge($analysis['summary'], ['token' => $batch->token]),
        ])->save();

        $this->audit->record(
            $actor,
            'assessor.import_mapping_applied',
            $batch,
            null,
            [
                'batch_token' => $batch->token,
                'mode' => $mode,
                'mapping' => $normalized,
                'total_rows' => $batch->total_rows,
            ],
            'Pemetaan kolom impor asesor diterapkan.',
            $request,
        );

        return [
            'batch' => $batch->fresh(),
            'rows' => $analysis['rows'],
            'summary' => $batch->summary,
            'needs_mapping' => false,
            'headers' => $headers,
            'mapping' => $normalized,
            'mode' => $mode,
        ];
    }

    /**
     * @return array{queued: bool, batch: AssessorImportBatch}
     */
    public function confirm(AssessorImportBatch $batch, User $actor, Request $request): array
    {
        if ((int) $batch->user_id !== (int) $actor->getKey()) {
            abort(404);
        }

        if (! in_array($batch->status, ['preview', 'queued'], true)) {
            return ['queued' => false, 'batch' => $batch];
        }

        $threshold = (int) config('sim_serti.assessor_import_queue_threshold', 100);

        if ((int) $batch->total_rows > $threshold) {
            $batch->forceFill(['status' => 'queued'])->save();
            ProcessAssessorImportJob::dispatch($batch->getKey());

            return ['queued' => true, 'batch' => $batch->fresh()];
        }

        return ['queued' => false, 'batch' => $this->processBatch($batch, $actor, $request)];
    }

    public function processBatch(AssessorImportBatch $batch, ?User $actor = null, ?Request $request = null): AssessorImportBatch
    {
        $actor ??= $batch->user;
        $request ??= request();

        $batch->forceFill(['status' => 'processing'])->save();

        if (! Storage::disk('local')->exists($batch->path)) {
            $batch->forceFill([
                'status' => 'failed',
                'errors' => [['line' => 0, 'messages' => ['Berkas impor tidak ditemukan pada penyimpanan privat.']]],
                'completed_at' => now(),
            ])->save();

            return $batch;
        }

        $extension = $batch->original_extension ?: (pathinfo((string) $batch->path, PATHINFO_EXTENSION) ?: 'csv');
        $mapping = $this->normalizeMapping($batch->mapping ?? [], $this->countColumnsFromMapping($batch->mapping ?? []));

        if (! $this->hasRequiredMapping($mapping)) {
            $mapping = $this->autoMap($this->readHeaders(Storage::disk('local')->path($batch->path), $extension));
        }

        $mode = in_array($batch->mode, ['add_only', 'update_limited'], true) ? $batch->mode : 'add_only';
        $options = $batch->options ?? [];
        $createAccount = array_key_exists('create_account', $options) ? (bool) $options['create_account'] : true;

        $analysis = $this->analyzeFile(
            Storage::disk('local')->path($batch->path),
            $extension,
            $mapping,
            $mode,
        );

        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $errors = $analysis['errors'];
        $reportRows = [];

        foreach ($analysis['rows'] as $row) {
            $messages = $row['errors'];

            if ($messages !== []) {
                $skipped++;
                $reportRows[] = $this->reportRow($row, 'gagal', 'lewati', $messages);

                continue;
            }

            try {
                if (($row['action'] ?? 'create') === 'update' && $row['target_id']) {
                    $updatedRecord = $this->updateAssessorRow((int) $row['target_id'], $row, $batch, $actor, $request, $createAccount);

                    if ($updatedRecord === null) {
                        $skipped++;
                        $message = ['Data asesor target tidak ditemukan.'];
                        $errors[] = ['line' => $row['line'], 'messages' => $message];
                        $reportRows[] = $this->reportRow($row, 'gagal', 'lewati', $message);

                        continue;
                    }

                    $updated++;
                    $reportRows[] = $this->reportRow($row, 'berhasil', 'diperbarui', ['Data terbatas & otorisasi skema diproses.']);
                } else {
                    $this->createAssessorRow($row, $batch, $actor, $request, $createAccount);
                    $imported++;
                    $reportRows[] = $this->reportRow($row, 'berhasil', 'dibuat', ['Asesor dibuat nonaktif; menunggu verifikasi.']);
                }
            } catch (QueryException) {
                $skipped++;
                $message = ['Data duplikat atau melanggar constraint database; baris dilewati.'];
                $errors[] = ['line' => $row['line'], 'messages' => $message];
                $reportRows[] = $this->reportRow($row, 'gagal', 'lewati', $message);
            } catch (ValidationException $exception) {
                $skipped++;
                $message = array_merge(...array_values($exception->errors()));
                $errors[] = ['line' => $row['line'], 'messages' => $message];
                $reportRows[] = $this->reportRow($row, 'gagal', 'lewati', $message);
            }
        }

        $reportPath = $this->writeReport($batch, $reportRows);

        $batch->forceFill([
            'status' => 'completed',
            'imported_rows' => $imported,
            'updated_rows' => $updated,
            'skipped_rows' => $skipped,
            'error_rows' => count($errors),
            'errors' => $errors,
            'summary' => [
                'total_rows' => count($analysis['rows']),
                'imported_rows' => $imported,
                'updated_rows' => $updated,
                'skipped_rows' => $skipped,
                'error_rows' => count($errors),
                'valid_rows' => $analysis['summary']['valid_rows'],
                'invalid_rows' => $analysis['summary']['invalid_rows'],
                'mode' => $mode,
            ],
            'report_path' => $reportPath,
            'completed_at' => now(),
        ])->save();

        $this->audit->record(
            $actor,
            'assessor.import_confirmed',
            $batch,
            ['status' => 'preview'],
            [
                'batch_token' => $batch->token,
                'file_name' => $batch->original_name,
                'imported_rows' => $imported,
                'updated_rows' => $updated,
                'skipped_rows' => $skipped,
                'error_rows' => count($errors),
                'mode' => $mode,
            ],
            "Impor data asesor dikonfirmasi: {$imported} dibuat, {$updated} diperbarui, {$skipped} dilewati.",
            $request,
        );

        return $batch->fresh();
    }

    public function report(AssessorImportBatch $batch, User $actor, Request $request): StreamedResponse
    {
        if (! $batch->report_path || ! Storage::disk('local')->exists($batch->report_path)) {
            abort(404);
        }

        $this->audit->record(
            $actor,
            'assessor.import_report_downloaded',
            $batch,
            null,
            ['batch_token' => $batch->token],
            'Laporan hasil impor asesor diunduh.',
            $request,
        );

        $content = Storage::disk('local')->get($batch->report_path);
        $filename = 'laporan-impor-asesor-'.$batch->token.'.csv';

        return response()->streamDownload(static function () use ($content): void {
            echo $content;
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array{rows: list<array<string, mixed>>, errors: list<array{line: int, messages: list<string>}>, summary: array<string, int>}
     */
    private function analyzeFile(string $localPath, string $extension, array $mapping, string $mode): array
    {
        $rows = [];
        $errors = [];
        $seenRegistration = [];
        $seenNationalId = [];
        $seenEmail = [];
        $line = 0;
        $isFirstRow = true;
        $schemeLookup = $this->schemeLookup();

        foreach ($this->reader->readRows($localPath, $extension) as $cells) {
            $line++;

            if ($isFirstRow) {
                $isFirstRow = false;

                continue;
            }

            if ($this->isEmptyRow($cells)) {
                continue;
            }

            $record = array_fill_keys(self::TEMPLATE_FIELDS, '');

            foreach ($mapping as $field => $index) {
                if (array_key_exists($field, $record)) {
                    $record[$field] = trim((string) ($cells[$index] ?? ''));
                }
            }

            $messages = [];
            $registration = strtoupper(trim($record['registration_number']));
            $name = trim($record['name']);
            $nationalId = preg_replace('/\s+/', '', $record['national_id']) ?? $record['national_id'];
            $email = strtolower(trim($record['email']));
            $phone = trim($record['phone']);

            $existing = null;

            if ($registration !== '') {
                $existing = Assessor::withTrashed()->where('registration_number', $registration)->first();
            }

            if ($registration === '') {
                $messages[] = 'Nomor identitas asesor wajib diisi.';
            } elseif (! preg_match('/^[A-Za-z0-9_-]+$/', $registration)) {
                $messages[] = 'Nomor identitas asesor hanya boleh huruf, angka, tanda hubung, dan garis bawah.';
            } elseif (mb_strlen($registration) > 50) {
                $messages[] = 'Nomor identitas asesor maksimal 50 karakter.';
            } elseif (isset($seenRegistration[$registration])) {
                $messages[] = 'Nomor identitas asesor duplikat di dalam berkas.';
            } elseif ($existing && $mode !== 'update_limited') {
                $messages[] = 'Nomor identitas asesor sudah terdaftar di database.';
            }

            if ($name === '') {
                $messages[] = 'Nama lengkap wajib diisi.';
            } elseif (mb_strlen($name) > 255) {
                $messages[] = 'Nama lengkap maksimal 255 karakter.';
            }

            if ($nationalId !== '') {
                if (! preg_match('/^\d{8,32}$/', $nationalId)) {
                    $messages[] = 'NIK harus terdiri dari 8 sampai 32 digit angka.';
                } elseif (isset($seenNationalId[$nationalId])) {
                    $messages[] = 'NIK duplikat di dalam berkas.';
                } else {
                    $duplicateNational = Assessor::withTrashed()
                        ->where('national_id', $nationalId)
                        ->when($existing, fn ($query) => $query->whereKeyNot($existing->getKey()))
                        ->exists();

                    if ($duplicateNational) {
                        $messages[] = 'NIK sudah terdaftar pada asesor lain.';
                    }
                }
            }

            if ($email === '') {
                $messages[] = 'Email wajib diisi.';
            } elseif (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $messages[] = 'Format email tidak valid.';
            } elseif (isset($seenEmail[$email])) {
                $messages[] = 'Email duplikat di dalam berkas.';
            } else {
                $duplicateEmail = Assessor::withTrashed()
                    ->whereRaw('lower(email) = ?', [$email])
                    ->when($existing, fn ($query) => $query->whereKeyNot($existing->getKey()))
                    ->exists();

                if ($duplicateEmail) {
                    $messages[] = 'Email sudah terdaftar pada asesor lain.';
                } else {
                    $existingUser = User::withTrashed()->whereRaw('lower(email) = ?', [$email])->first();

                    if ($existingUser && (! $existingUser->hasRole(UserRole::Asesor->value) || $existingUser->trashed())) {
                        $messages[] = 'Email sudah digunakan akun dengan role lain.';
                    }
                }
            }

            if ($phone !== '' && ! preg_match('/^[0-9+\-()\s.]{6,30}$/', $phone)) {
                $messages[] = 'Format nomor HP tidak valid.';
            }

            $authorizationStart = null;
            $authorizationEnd = null;

            if ($record['authorization_start'] !== '') {
                $authorizationStart = $this->normalizeDate($record['authorization_start']);

                if ($authorizationStart === null) {
                    $messages[] = 'Tanggal mulai otorisasi tidak valid (gunakan YYYY-MM-DD).';
                }
            }

            if ($record['authorization_end'] !== '') {
                $authorizationEnd = $this->normalizeDate($record['authorization_end']);

                if ($authorizationEnd === null) {
                    $messages[] = 'Tanggal akhir otorisasi tidak valid (gunakan YYYY-MM-DD).';
                }
            }

            if ($authorizationStart && $authorizationEnd && $authorizationEnd < $authorizationStart) {
                $messages[] = 'Tanggal akhir otorisasi tidak boleh sebelum tanggal mulai.';
            }

            $requestedStatus = null;

            if ($record['status'] !== '') {
                $requestedStatus = $this->normalizeStatus($record['status']);

                if ($requestedStatus === null) {
                    $messages[] = 'Status asesor tidak dikenal.';
                }
            }

            $schemeIds = [];

            if ($record['schemes'] !== '') {
                $tokens = array_values(array_filter(array_map('trim', preg_split('/[;|\r\n]+/', $record['schemes']) ?: [])));

                foreach ($tokens as $token) {
                    $scheme = $schemeLookup[mb_strtolower($token)] ?? null;

                    if (! $scheme) {
                        $messages[] = "Skema sertifikasi tidak dikenal: {$token}.";
                        continue;
                    }

                    $schemeIds[$scheme['id']] = $scheme;
                }
            }

            $action = ($mode === 'update_limited' && $existing) ? 'update' : 'create';
            $targetId = $action === 'update' && $existing ? (int) $existing->getKey() : null;

            if ($mode === 'update_limited' && $existing === null && $registration !== '' && ! isset($seenRegistration[$registration])) {
                // Mode update terbatas tetap mengizinkan penambahan data baru
                // yang valid (konsisten dengan impor asesi), tetapi data lama
                // tidak ditimpa identitasnya.
                $action = 'create';
            }

            if ($registration !== '' && ! isset($seenRegistration[$registration])) {
                $seenRegistration[$registration] = true;
            }

            if ($nationalId !== '' && ! isset($seenNationalId[$nationalId])) {
                $seenNationalId[$nationalId] = true;
            }

            if ($email !== '' && ! isset($seenEmail[$email])) {
                $seenEmail[$email] = true;
            }

            if ($messages !== []) {
                $errors[] = ['line' => $line, 'messages' => $messages];
            }

            $rows[] = [
                'line' => $line,
                'record' => $record,
                'data' => [
                    'registration_number' => $registration,
                    'name' => $name,
                    'national_id' => $nationalId !== '' ? $nationalId : null,
                    'email' => $email,
                    'phone' => $phone !== '' ? $phone : null,
                    'address' => $record['address'] !== '' ? $record['address'] : null,
                    'certificate_number' => $record['certificate_number'] !== '' ? $record['certificate_number'] : null,
                    'competency_field' => $record['competency_field'] !== '' ? $record['competency_field'] : null,
                    'notes' => $record['notes'] !== '' ? $record['notes'] : null,
                    'requested_status' => $requestedStatus,
                    'authorization_start' => $authorizationStart,
                    'authorization_end' => $authorizationEnd,
                    'schemes' => array_values($schemeIds),
                ],
                'errors' => $messages,
                'action' => $action,
                'target_id' => $targetId,
            ];
        }

        $total = count($rows);
        $invalid = count(array_filter($rows, static fn (array $row): bool => $row['errors'] !== []));
        $valid = $total - $invalid;

        return [
            'rows' => $rows,
            'errors' => $errors,
            'summary' => [
                'total_rows' => $total,
                'valid_rows' => $valid,
                'invalid_rows' => $invalid,
                'create_rows' => count(array_filter($rows, static fn (array $row): bool => $row['errors'] === [] && $row['action'] === 'create')),
                'update_rows' => count(array_filter($rows, static fn (array $row): bool => $row['errors'] === [] && $row['action'] === 'update')),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function createAssessorRow(array $row, AssessorImportBatch $batch, User $actor, Request $request, bool $createAccount): Assessor
    {
        $data = $row['data'];

        return DB::transaction(function () use ($data, $batch, $actor, $request, $createAccount): Assessor {
            $user = $createAccount ? $this->resolveOrCreateAccount($data, $batch, $actor, $request) : null;

            $assessor = Assessor::create([
                'user_id' => $user?->getKey(),
                'registration_number' => $data['registration_number'],
                'name' => $data['name'],
                'national_id' => $data['national_id'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'address' => $data['address'],
                'certificate_number' => $data['certificate_number'],
                'competency_field' => $data['competency_field'],
                'notes' => $data['notes'],
                // Import tidak pernah mengaktifkan asesor secara otomatis.
                'status' => AssessorStatus::Inactive,
                'is_active' => false,
            ]);

            $this->recordHistory($assessor, null, $batch, $actor, 'imported', [
                'competency_field' => $assessor->competency_field,
                'authorized_from' => $data['authorization_start'],
                'authorized_to' => $data['authorization_end'],
                'requested_status' => $data['requested_status'],
                'details' => [
                    'source' => 'import',
                    'batch_token' => $batch->token,
                    'file_name' => $batch->original_name,
                    'requested_status' => $data['requested_status'],
                    'applied_status' => AssessorStatus::Inactive->value,
                    'certificate_number' => $assessor->certificate_number,
                    'account_linked' => $user !== null,
                ],
            ]);

            $this->syncAuthorizations($assessor, $data, $batch, $actor);

            $this->audit->record(
                $actor,
                'assessor.imported',
                $assessor,
                null,
                $this->auditValues($assessor) + [
                    'source' => 'csv_import',
                    'batch_token' => $batch->token,
                    'file_name' => $batch->original_name,
                    'requested_status' => $data['requested_status'],
                    'scheme_ids' => array_column($data['schemes'], 'id'),
                ],
                "Asesor {$assessor->name} diimpor dari berkas {$batch->original_name} (status nonaktif).",
                $request,
            );

            return $assessor;
        });
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function updateAssessorRow(int $assessorId, array $row, AssessorImportBatch $batch, User $actor, Request $request, bool $createAccount): ?Assessor
    {
        $assessor = Assessor::query()->whereKey($assessorId)->first();

        if (! $assessor) {
            return null;
        }

        $data = $row['data'];

        return DB::transaction(function () use ($assessor, $data, $batch, $actor, $request, $createAccount): Assessor {
            $before = [];

            $updates = [];

            foreach (self::LIMITED_UPDATE_FIELDS as $field) {
                // Kolom kosong tidak menghapus data yang sudah ada.
                if (array_key_exists($field, $data) && $data[$field] !== null && $data[$field] !== '') {
                    $before[$field] = $assessor->{$field};
                    $updates[$field] = $data[$field];
                }
            }

            if ($createAccount && $assessor->user_id === null) {
                $user = $this->resolveOrCreateAccount($data, $batch, $actor, $request);

                if ($user !== null) {
                    $updates['user_id'] = $user->getKey();
                }
            }

            $assessor->fill($updates)->save();

            $this->recordHistory($assessor, null, $batch, $actor, 'import_updated', [
                'competency_field' => $assessor->competency_field,
                'authorized_from' => $data['authorization_start'],
                'authorized_to' => $data['authorization_end'],
                'requested_status' => $data['requested_status'],
                'details' => [
                    'source' => 'import',
                    'batch_token' => $batch->token,
                    'updated_fields' => array_keys($updates),
                    'requested_status' => $data['requested_status'],
                    'applied_status' => $assessor->status?->value,
                ],
            ]);

            $this->syncAuthorizations($assessor, $data, $batch, $actor);

            $this->audit->record(
                $actor,
                'assessor.import_updated',
                $assessor,
                $before,
                $this->auditValues($assessor->fresh()) + [
                    'source' => 'csv_import',
                    'batch_token' => $batch->token,
                    'updated_fields' => array_keys($updates),
                ],
                "Data terbatas asesor {$assessor->name} diperbarui melalui impor {$batch->original_name}.",
                $request,
            );

            return $assessor;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncAuthorizations(Assessor $assessor, array $data, AssessorImportBatch $batch, User $actor): void
    {
        foreach ($data['schemes'] as $scheme) {
            $active = $data['authorization_end'] === null || $data['authorization_end'] >= now()->toDateString();

            $authorization = $assessor->assessorSchemes()
                ->where('scheme_id', $scheme['id'])
                ->first();

            if ($authorization) {
                $authorization->fill([
                    'assigned_at' => $data['authorization_start'] ?? $authorization->assigned_at,
                    'expires_at' => $data['authorization_end'] ?? $authorization->expires_at,
                    'is_active' => $active,
                ])->save();
            } else {
                $assessor->assessorSchemes()->create([
                    'scheme_id' => $scheme['id'],
                    'assigned_at' => $data['authorization_start'],
                    'expires_at' => $data['authorization_end'],
                    'is_active' => $active,
                ]);
            }

            $this->recordHistory($assessor, (int) $scheme['id'], $batch, $actor, 'import_authorization', [
                'competency_field' => $data['competency_field'],
                'authorized_from' => $data['authorization_start'],
                'authorized_to' => $data['authorization_end'],
                'requested_status' => $data['requested_status'],
                'details' => [
                    'source' => 'import',
                    'scheme_code' => $scheme['code'],
                    'scheme_name' => $scheme['name'],
                    'batch_token' => $batch->token,
                    'authorization_active' => $active,
                ],
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function recordHistory(Assessor $assessor, ?int $schemeId, AssessorImportBatch $batch, User $actor, string $action, array $attributes): AssessorAuthorizationHistory
    {
        return AssessorAuthorizationHistory::create(array_merge([
            'assessor_id' => $assessor->getKey(),
            'scheme_id' => $schemeId,
            'batch_id' => $batch->getKey(),
            'actor_id' => $actor->getKey(),
            'action' => $action,
        ], $attributes));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function resolveOrCreateAccount(array $data, AssessorImportBatch $batch, User $actor, Request $request): ?User
    {
        $email = strtolower(trim((string) ($data['email'] ?? '')));

        if ($email === '') {
            return null;
        }

        $existing = User::withTrashed()->whereRaw('lower(email) = ?', [$email])->first();

        if ($existing) {
            if ($existing->trashed() || ! $existing->hasRole(UserRole::Asesor->value)) {
                return null;
            }

            $linkedElsewhere = Assessor::withTrashed()->where('user_id', $existing->getKey())->exists();

            return $linkedElsewhere ? null : $existing;
        }

        $user = User::create([
            'name' => (string) ($data['name'] ?? 'Asesor'),
            'email' => $email,
            'phone' => $data['phone'] ?? null,
            'password' => Str::random(64),
            'is_active' => false,
            'email_verified_at' => null,
        ]);

        // Role selalu ditentukan server: hanya `asesor`.
        $user->assignRole(UserRole::Asesor->value);

        $this->invitations->issue($user, UserRole::Asesor->value, $actor, 'assessor_import', $request);

        return $user;
    }

    /**
     * @return array<string, array{id: int, code: string, name: string}>
     */
    private function schemeLookup(): array
    {
        $lookup = [];

        foreach (Scheme::withTrashed()->get(['id', 'code', 'name']) as $scheme) {
            $lookup[mb_strtolower((string) $scheme->code)] = [
                'id' => (int) $scheme->getKey(),
                'code' => (string) $scheme->code,
                'name' => (string) $scheme->name,
            ];
            $lookup[mb_strtolower((string) $scheme->name)] = [
                'id' => (int) $scheme->getKey(),
                'code' => (string) $scheme->code,
                'name' => (string) $scheme->name,
            ];
        }

        return $lookup;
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
            'email' => $assessor->email,
            'phone' => $assessor->phone,
            'national_id' => $assessor->national_id ? str_repeat('*', max(strlen($assessor->national_id) - 4, 0)).substr($assessor->national_id, -4) : null,
            'certificate_number' => $assessor->certificate_number,
            'competency_field' => $assessor->competency_field,
            'status' => $assessor->status?->value,
            'is_active' => $assessor->is_active,
            'notes' => $assessor->notes,
        ];
    }

    /**
     * @return list<string>
     */
    private function readHeaders(string $localPath, string $extension): array
    {
        foreach ($this->reader->readRows($localPath, $extension) as $cells) {
            if (! $this->isEmptyRow($cells)) {
                return array_values(array_map(static fn ($value): string => trim((string) $value), $cells));
            }
        }

        return [];
    }

    /**
     * @param  list<string>  $headers
     * @return array<string, int>
     */
    private function autoMap(array $headers): array
    {
        $mapping = [];

        foreach ($headers as $index => $header) {
            $canonical = self::ALIASES[$this->normalizeHeader($header)] ?? null;

            if ($canonical !== null && ! array_key_exists($canonical, $mapping)) {
                $mapping[$canonical] = $index;
            }
        }

        return $mapping;
    }

    private function normalizeHeader(string $header): string
    {
        $header = strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', $header) ?? $header));

        return trim((string) preg_replace('/[^a-z0-9]+/', '_', $header), '_');
    }

    /**
     * @param  array<string, int|string>  $mapping
     * @return array<string, int>
     */
    private function normalizeMapping(array $mapping, int $columnCount): array
    {
        $normalized = [];

        foreach ($mapping as $field => $index) {
            if ($field === '' || $field === null || ! is_numeric($index) || (int) $index < 0) {
                continue;
            }

            if ($columnCount > 0 && (int) $index >= $columnCount) {
                continue;
            }

            $field = in_array($field, self::TEMPLATE_FIELDS, true)
                ? $field
                : (self::ALIASES[$this->normalizeHeader((string) $field)] ?? null);

            if ($field !== null) {
                $normalized[$field] = (int) $index;
            }
        }

        return $normalized;
    }

    /**
     * @param  array<string, int|string>  $mapping
     */
    private function hasRequiredMapping(array $mapping): bool
    {
        foreach (self::REQUIRED_FIELDS as $field) {
            if (! array_key_exists($field, $mapping)) {
                return false;
            }
        }

        return true;
    }

    private function countColumnsFromMapping(array $mapping): int
    {
        $max = -1;

        foreach ($mapping as $index) {
            if (is_numeric($index)) {
                $max = max($max, (int) $index);
            }
        }

        return $max + 1;
    }

    /**
     * @param  list<string>  $cells
     */
    private function isEmptyRow(array $cells): bool
    {
        foreach ($cells as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    private function normalizeStatus(string $value): ?string
    {
        $value = strtolower(trim($value));

        if (in_array($value, AssessorStatus::values(), true)) {
            return $value;
        }

        foreach (AssessorStatus::cases() as $case) {
            if (strtolower($case->label()) === $value) {
                return $case->value;
            }
        }

        return null;
    }

    private function normalizeDate(string $value): ?string
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        } elseif (preg_match('/^\d{1,2}[\/\-]\d{1,2}[\/\-]\d{4}$/', $value)) {
            $date = \DateTimeImmutable::createFromFormat('!d-m-Y', str_replace('/', '-', $value))
                ?: \DateTimeImmutable::createFromFormat('!d/m/Y', $value);
        } else {
            return null;
        }

        if (! $date) {
            return null;
        }

        $errors = \DateTimeImmutable::getLastErrors();

        if (is_array($errors) && (($errors['warning_count'] ?? 0) > 0 || ($errors['error_count'] ?? 0) > 0)) {
            return null;
        }

        return $date->format('Y-m-d');
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<string>  $messages
     * @return array<string, mixed>
     */
    private function reportRow(array $row, string $status, string $action, array $messages): array
    {
        return [
            'line' => $row['line'],
            'status' => $status,
            'action' => $action,
            'message' => implode('; ', $messages),
            'registration_number' => $row['data']['registration_number'] ?? '',
            'name' => $row['data']['name'] ?? '',
            'email' => $row['data']['email'] ?? '',
            'requested_status' => $row['data']['requested_status'] ?? '',
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $reportRows
     */
    private function writeReport(AssessorImportBatch $batch, array $reportRows): string
    {
        $handle = fopen('php://temp', 'r+');

        if ($handle === false) {
            throw new \RuntimeException('Tidak dapat membuat laporan impor.');
        }

        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, ['baris', 'status', 'aksi', 'pesan', 'nomor_identitas_asesor', 'nama', 'email', 'status_diminta']);

        foreach ($reportRows as $row) {
            fputcsv($handle, [
                $row['line'],
                $row['status'],
                $row['action'],
                $this->safeCell((string) $row['message']),
                $this->safeCell((string) $row['registration_number']),
                $this->safeCell((string) $row['name']),
                $this->safeCell((string) $row['email']),
                $row['requested_status'],
            ]);
        }

        rewind($handle);
        $content = (string) stream_get_contents($handle);
        fclose($handle);

        $path = 'assessors/imports/reports/'.$batch->token.'-result.csv';
        Storage::disk('local')->put($path, $content);

        return $path;
    }

    private function safeCell(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@'], true)) {
            return "'".$value;
        }

        return $value;
    }
}
