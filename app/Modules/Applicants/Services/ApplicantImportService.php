<?php

namespace App\Modules\Applicants\Services;

use App\Enums\EntityStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Applicants\Jobs\ProcessApplicantImportJob;
use App\Modules\Applicants\Models\ApplicantImportBatch;
use App\Modules\Applicants\Support\ApplicantDataMapper;
use App\Modules\UserManagement\Services\AccountInvitationService;
use App\Modules\UserManagement\Services\AuditLogService;
use App\Support\Import\ImportFileReader;
use App\Support\Import\TemplateWriter;
use App\Support\Rbac\DataScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicantImportService
{
    /** @var list<string> Header domain lengkap (kompatibel impor CSV Sprint 11A). */
    public const HEADERS = [
        'nik', 'name', 'email', 'phone', 'whatsapp', 'gender', 'birth_place', 'birth_date',
        'citizenship', 'religion', 'marital_status', 'address', 'province', 'city', 'district',
        'village', 'postal_code', 'education_level', 'program_study', 'graduation_year',
        'diploma_number', 'occupation', 'employment_status', 'employment_field', 'institution_name',
        'company_address', 'position', 'work_experience', 'notes',
    ];

    /** @var list<string> Kolom template ringkas Sprint 21A (11 kolom). */
    public const TEMPLATE_FIELDS = [
        'nik', 'name', 'birth_place', 'birth_date', 'gender', 'email', 'phone', 'address',
        'education_level', 'occupation', 'institution_name',
    ];

    /** @var list<string> Label kolom template Excel/CSV Sprint 21A. */
    public const TEMPLATE_LABELS = [
        'NIK', 'Nama Lengkap', 'Tempat Lahir', 'Tanggal Lahir', 'Jenis Kelamin', 'Email',
        'Nomor HP', 'Alamat', 'Pendidikan Terakhir', 'Pekerjaan', 'Instansi/Perusahaan',
    ];

    /** @var list<string> */
    private const REQUIRED_FIELDS = ['nik', 'name', 'email', 'phone'];

    /** @var list<string> Kolom yang boleh ditimpa pada mode update terbatas. */
    public const LIMITED_UPDATE_FIELDS = [
        'phone', 'address', 'education_level', 'occupation', 'institution_name',
    ];

    /** @var array<string, string> */
    private const ALIASES = [
        'nik' => 'nik', 'nomor_nik' => 'nik', 'no_nik' => 'nik', 'ktp' => 'nik',
        'name' => 'name', 'nama' => 'name', 'nama_lengkap' => 'name', 'nama_asesi' => 'name',
        'email' => 'email', 'e_mail' => 'email', 'surel' => 'email', 'alamat_email' => 'email',
        'phone' => 'phone', 'telepon' => 'phone', 'telp' => 'phone', 'no_hp' => 'phone',
        'nomor_hp' => 'phone', 'hp' => 'phone', 'nomor_telepon' => 'phone', 'wa' => 'whatsapp',
        'whatsapp' => 'whatsapp', 'no_wa' => 'whatsapp', 'nomor_whatsapp' => 'whatsapp',
        'gender' => 'gender', 'jenis_kelamin' => 'gender', 'jk' => 'gender', 'kelamin' => 'gender',
        'birth_place' => 'birth_place', 'tempat_lahir' => 'birth_place',
        'birth_date' => 'birth_date', 'tanggal_lahir' => 'birth_date', 'tgl_lahir' => 'birth_date',
        'lahir_tanggal' => 'birth_date',
        'citizenship' => 'citizenship', 'kewarganegaraan' => 'citizenship',
        'religion' => 'religion', 'agama' => 'religion',
        'marital_status' => 'marital_status', 'status_pernikahan' => 'marital_status',
        'status_kawin' => 'marital_status',
        'address' => 'address', 'alamat' => 'address', 'alamat_lengkap' => 'address',
        'province' => 'province', 'provinsi' => 'province',
        'city' => 'city', 'kabupaten' => 'city', 'kota' => 'city', 'kabupaten_kota' => 'city',
        'district' => 'district', 'kecamatan' => 'district',
        'village' => 'village', 'kelurahan' => 'village', 'desa' => 'village',
        'kelurahan_desa' => 'village',
        'postal_code' => 'postal_code', 'kode_pos' => 'postal_code',
        'education_level' => 'education_level', 'pendidikan' => 'education_level',
        'pendidikan_terakhir' => 'education_level',
        'program_study' => 'program_study', 'program_studi' => 'program_study', 'jurusan' => 'program_study',
        'graduation_year' => 'graduation_year', 'tahun_lulus' => 'graduation_year',
        'diploma_number' => 'diploma_number', 'nomor_ijazah' => 'diploma_number',
        'occupation' => 'occupation', 'pekerjaan' => 'occupation',
        'employment_status' => 'employment_status', 'status_pekerjaan' => 'employment_status',
        'employment_field' => 'employment_field', 'bidang_pekerjaan' => 'employment_field',
        'institution_name' => 'institution_name', 'instansi' => 'institution_name',
        'perusahaan' => 'institution_name', 'instansi_perusahaan' => 'institution_name',
        'nama_instansi' => 'institution_name',
        'company_address' => 'company_address', 'alamat_perusahaan' => 'company_address',
        'position' => 'position', 'jabatan' => 'position',
        'work_experience' => 'work_experience', 'pengalaman_kerja' => 'work_experience',
        'notes' => 'notes', 'catatan' => 'notes', 'keterangan' => 'notes',
    ];

    public function __construct(
        private readonly AuditLogService $audit,
        private readonly ApplicantProfileStatusService $statuses,
        private readonly AccountInvitationService $invitations,
        private readonly DataScope $scope,
        private readonly ImportFileReader $reader,
        private readonly TemplateWriter $templates,
    ) {}

    /**
     * Template CSV legacy (29 kolom) yang dipertahankan untuk kompatibilitas.
     */
    public function template(): string
    {
        return implode(',', self::HEADERS)."\r\n";
    }

    public function templateCsv(): string
    {
        return $this->templates->csv(self::TEMPLATE_LABELS, [[
            '3201010101010001', 'Contoh Nama Asesi', 'Garut', '1995-05-05', 'L', 'contoh@example.test',
            '081234567890', 'Jl. Contoh No. 1', 'S1', 'Staf', 'PT Contoh',
        ]]);
    }

    public function templateXlsx(): string
    {
        return $this->templates->xlsx(self::TEMPLATE_LABELS, [[
            '3201010101010001', 'Contoh Nama Asesi', 'Garut', '1995-05-05', 'L', 'contoh@example.test',
            '081234567890', 'Jl. Contoh No. 1', 'S1', 'Staf', 'PT Contoh',
        ]]);
    }

    /**
     * @param  array{mapping?: array<string, int|string>|null, mode?: string|null, create_account?: mixed}  $overrides
     * @return array{batch: ApplicantImportBatch, rows: list<array<string, mixed>>, summary: array<string, mixed>, needs_mapping: bool, headers: list<string>, mapping: array<string, int>, mode: string, detected_mapping: array<string, int>}
     */
    public function preview(UploadedFile $file, User $actor, Request $request, array $overrides = []): array
    {
        $extension = $this->reader->validateUpload($file, (int) config('sim_serti.applicant_import_max_kb', 5120));
        $token = Str::random(48);
        $path = 'applicants/imports/'.$token.'.'.$extension;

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
        $readerHeaders = $this->readHeaders($localPath, $extension);

        if ($readerHeaders === []) {
            Storage::disk('local')->delete($path);

            throw ValidationException::withMessages(['file' => 'Berkas impor kosong atau tidak memiliki baris header.']);
        }

        $detected = $this->autoMap($readerHeaders);
        $mapping = $this->normalizeMapping($overrides['mapping'] ?? $detected, count($readerHeaders));
        $mode = $this->normalizeMode($overrides['mode'] ?? 'add_only', $actor);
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
            $batch = ApplicantImportBatch::create($base + [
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
                'applicant.import_mapping_required',
                $batch,
                null,
                ['batch_token' => $token, 'file_name' => $batch->original_name],
                'Berkas impor asesi memerlukan pemetaan kolom.',
                $request,
            );

            return [
                'batch' => $batch,
                'rows' => [],
                'summary' => $batch->summary,
                'needs_mapping' => true,
                'headers' => $readerHeaders,
                'mapping' => $mapping,
                'detected_mapping' => $detected,
                'mode' => $mode,
            ];
        }

        $analysis = $this->analyzeFile($localPath, $extension, $mapping, $mode, $actor);
        $batch = ApplicantImportBatch::create($base + [
            'status' => 'preview',
            'total_rows' => $analysis['summary']['total_rows'],
            'error_rows' => $analysis['summary']['invalid_rows'],
            'errors' => $analysis['errors'],
            'summary' => $this->summaryForStorage($analysis['summary'], $token),
        ]);

        $this->audit->record(
            $actor,
            'applicant.import_previewed',
            $batch,
            null,
            [
                'batch_token' => $token,
                'file_name' => $batch->original_name,
                'total_rows' => $batch->total_rows,
                'valid_rows' => $analysis['summary']['valid_rows'],
                'mode' => $mode,
            ],
            'Pratinjau impor data asesi dibuat.',
            $request,
        );

        return [
            'batch' => $batch,
            'rows' => $analysis['rows'],
            'summary' => $this->summaryForStorage($analysis['summary'], $token),
            'needs_mapping' => false,
            'headers' => $readerHeaders,
            'mapping' => $mapping,
            'detected_mapping' => $detected,
            'mode' => $mode,
        ];
    }

    /**
     * Terapkan pemetaan kolom manual pada batch berstatus mapping.
     *
     * @param  array<string, int|string>  $mapping
     * @return array{batch: ApplicantImportBatch, rows: list<array<string, mixed>>, summary: array<string, mixed>, needs_mapping: bool, headers: list<string>, mapping: array<string, int>, mode: string}
     */
    public function applyMapping(ApplicantImportBatch $batch, array $mapping, ?string $mode, User $actor, Request $request): array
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
        $mode = $this->normalizeMode($mode ?? $batch->mode ?? 'add_only', $actor);

        if (! $this->hasRequiredMapping($normalized)) {
            throw ValidationException::withMessages([
                'mapping' => 'Kolom wajib (NIK, nama, email, nomor HP) harus dipetakan.',
            ]);
        }

        $analysis = $this->analyzeFile($localPath, $extension, $normalized, $mode, $actor);

        $batch->forceFill([
            'status' => 'preview',
            'mode' => $mode,
            'mapping' => $normalized,
            'total_rows' => $analysis['summary']['total_rows'],
            'error_rows' => $analysis['summary']['invalid_rows'],
            'errors' => $analysis['errors'],
            'summary' => $this->summaryForStorage($analysis['summary'], $batch->token),
        ])->save();

        $this->audit->record(
            $actor,
            'applicant.import_mapping_applied',
            $batch,
            null,
            [
                'batch_token' => $batch->token,
                'mode' => $mode,
                'mapping' => $normalized,
                'total_rows' => $batch->total_rows,
            ],
            'Pemetaan kolom impor asesi diterapkan.',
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
     * @return array{queued: bool, batch: ApplicantImportBatch}
     */
    public function confirm(ApplicantImportBatch $batch, User $actor, Request $request): array
    {
        if ((int) $batch->user_id !== (int) $actor->getKey()) {
            abort(404);
        }

        if (! in_array($batch->status, ['preview', 'queued'], true)) {
            return ['queued' => false, 'batch' => $batch];
        }

        $threshold = (int) config('sim_serti.applicant_import_queue_threshold', 100);

        if ((int) $batch->total_rows > $threshold) {
            $batch->forceFill(['status' => 'queued'])->save();
            ProcessApplicantImportJob::dispatch($batch->getKey());

            return ['queued' => true, 'batch' => $batch->fresh()];
        }

        return ['queued' => false, 'batch' => $this->processBatch($batch, $actor, $request)];
    }

    public function processBatch(ApplicantImportBatch $batch, ?User $actor = null, ?Request $request = null): ApplicantImportBatch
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

        $mode = $this->normalizeMode($batch->mode ?? 'add_only', $actor);
        $options = $batch->options ?? [];
        $createAccount = array_key_exists('create_account', $options)
            ? (bool) $options['create_account']
            : true;

        $analysis = $this->analyzeFile(
            Storage::disk('local')->path($batch->path),
            $extension,
            $mapping,
            $mode,
            $actor,
        );

        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $errors = $analysis['errors'];
        $reportRows = [];

        foreach ($analysis['rows'] as $row) {
            $status = 'gagal';
            $action = $row['action'] ?? 'skip';
            $messages = $row['errors'];

            if ($messages !== []) {
                $skipped++;
                $reportRows[] = $this->reportRow($row, 'gagal', 'lewati', $messages);

                continue;
            }

            try {
                if ($action === 'update' && $row['target_id']) {
                    $updatedRecord = $this->applyLimitedUpdate((int) $row['target_id'], $row['data'], $batch, $actor, $request);

                    if ($updatedRecord === null) {
                        $skipped++;
                        $message = ['Data target tidak ditemukan atau berada di luar lingkup akses.'];
                        $errors[] = ['line' => $row['line'], 'messages' => $message];
                        $reportRows[] = $this->reportRow($row, 'gagal', 'lewati', $message);

                        continue;
                    }

                    $updated++;
                    $status = 'berhasil';
                    $action = 'diperbarui';
                    $messages = ['Data terbatas diperbarui.'];
                    $reportRows[] = $this->reportRow($row, $status, $action, $messages);
                } else {
                    $this->createApplicantRow($row['data'], $batch, $actor, $request, $createAccount);
                    $imported++;
                    $status = 'berhasil';
                    $action = 'dibuat';
                    $messages = ['Asesi dibuat.'];
                    $reportRows[] = $this->reportRow($row, $status, $action, $messages);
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

        $summary = [
            'total_rows' => count($analysis['rows']),
            'imported_rows' => $imported,
            'updated_rows' => $updated,
            'skipped_rows' => $skipped,
            'error_rows' => count($errors),
            'valid_rows' => $analysis['summary']['valid_rows'],
            'invalid_rows' => $analysis['summary']['invalid_rows'],
            'mode' => $mode,
        ];

        $batch->forceFill([
            'status' => 'completed',
            'imported_rows' => $imported,
            'updated_rows' => $updated,
            'skipped_rows' => $skipped,
            'error_rows' => count($errors),
            'errors' => $errors,
            'summary' => $summary,
            'report_path' => $reportPath,
            'completed_at' => now(),
        ])->save();

        $this->audit->record(
            $actor,
            'applicant.import_confirmed',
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
            "Impor data asesi dikonfirmasi: {$imported} dibuat, {$updated} diperbarui, {$skipped} dilewati.",
            $request,
        );

        return $batch->fresh();
    }

    public function report(ApplicantImportBatch $batch, User $actor, Request $request): StreamedResponse
    {
        if (! $batch->report_path || ! Storage::disk('local')->exists($batch->report_path)) {
            abort(404);
        }

        $this->audit->record(
            $actor,
            'applicant.import_report_downloaded',
            $batch,
            null,
            ['batch_token' => $batch->token],
            'Laporan hasil impor asesi diunduh.',
            $request,
        );

        $content = Storage::disk('local')->get($batch->report_path);
        $filename = 'laporan-impor-asesi-'.$batch->token.'.csv';

        return response()->streamDownload(static function () use ($content): void {
            echo $content;
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @param  Builder<Applicant>  $query
     */
    public function export(Builder $query, User $actor, Request $request): StreamedResponse
    {
        $filters = $request->only([
            'search', 'profile_status', 'status', 'is_active', 'scheme_id', 'mitra_id',
            'education_level', 'employment_status', 'registered_from', 'registered_to',
        ]);
        $first = (clone $query)->first();

        $this->audit->record(
            $actor,
            'applicant.exported',
            $first ?? new Applicant,
            null,
            ['filters' => $filters, 'count' => (clone $query)->count(), 'nik_masked' => true],
            'Data asesi diekspor ke CSV dengan NIK disamarkan.',
            $request,
        );

        $filename = 'data-asesi-'.now()->format('Ymd-His').'.csv';
        $columns = [
            'Nomor Asesi', 'NIK (Disamarkan)', 'Nama Lengkap', 'Email', 'Telepon', 'WhatsApp', 'Jenis Kelamin',
            'Tempat Lahir', 'Tanggal Lahir', 'Kewarganegaraan', 'Agama', 'Status Pernikahan',
            'Alamat', 'Provinsi', 'Kabupaten/Kota', 'Kecamatan', 'Kelurahan/Desa', 'Kode Pos',
            'Pendidikan Terakhir', 'Program Studi', 'Tahun Lulus', 'Nomor Ijazah',
            'Pekerjaan', 'Status Pekerjaan', 'Bidang Pekerjaan', 'Instansi/Perusahaan',
            'Alamat Perusahaan', 'Jabatan', 'Pengalaman Kerja',
            'Status Profil', 'Akun Aktif', 'Status Aktif', 'Dibuat Pada',
        ];

        return response()->streamDownload(function () use ($query, $columns): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $columns);

            (clone $query)->with(['user:id,email,is_active'])->orderBy('id')->chunk(500, function ($applicants) use ($handle): void {
                foreach ($applicants as $applicant) {
                    fputcsv($handle, [
                        $applicant->applicant_number,
                        $applicant->maskedNik(),
                        $this->safeCell($applicant->name),
                        $this->safeCell($applicant->email),
                        $this->safeCell($applicant->phone),
                        $this->safeCell($applicant->whatsapp),
                        $applicant->gender,
                        $this->safeCell($applicant->birth_place),
                        $applicant->birth_date?->format('Y-m-d'),
                        $applicant->citizenship,
                        $applicant->religion,
                        $applicant->marital_status,
                        $this->safeCell($applicant->address),
                        $applicant->province,
                        $applicant->city,
                        $applicant->district,
                        $applicant->village,
                        $applicant->postal_code,
                        $applicant->education_level,
                        $this->safeCell($applicant->program_study),
                        $applicant->graduation_year,
                        $this->safeCell($applicant->diploma_number),
                        $this->safeCell($applicant->occupation),
                        $applicant->employment_status,
                        $this->safeCell($applicant->employment_field),
                        $this->safeCell($applicant->institution_name),
                        $this->safeCell($applicant->company_address),
                        $this->safeCell($applicant->position),
                        $this->safeCell($applicant->work_experience),
                        $applicant->profile_status?->label(),
                        $applicant->user ? ($applicant->user->is_active ? 'Aktif' : 'Tidak Aktif') : 'Tanpa Akun',
                        $applicant->is_active ? 'Aktif' : 'Tidak Aktif',
                        $applicant->created_at?->format('Y-m-d H:i:s'),
                    ]);
                }
            });

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array{rows: list<array<string, mixed>>, errors: list<array{line: int, messages: list<string>}>, summary: array<string, int>}
     */
    private function analyzeFile(string $localPath, string $extension, array $mapping, string $mode, User $actor): array
    {
        $rows = [];
        $errors = [];
        $seenNik = [];
        $seenEmail = [];
        $line = 0;
        $isFirstRow = true;
        $isMitra = $this->isMitra($actor);
        $allowedUpdateIds = $isMitra ? $this->scopedApplicantIds($actor) : null;

        foreach ($this->reader->readRows($localPath, $extension) as $cells) {
            $line++;

            if ($isFirstRow) {
                $isFirstRow = false;

                continue;
            }

            if ($this->isEmptyRow($cells)) {
                continue;
            }

            $record = array_fill_keys(self::HEADERS, '');

            foreach ($mapping as $field => $index) {
                if (array_key_exists($field, $record)) {
                    $record[$field] = trim((string) ($cells[$index] ?? ''));
                }
            }

            $messages = [];
            $nik = preg_replace('/\s+/', '', $record['nik']) ?? $record['nik'];
            $email = strtolower(trim($record['email']));

            $existingByNik = null;
            $existingByEmail = null;

            if ($nik !== '' && preg_match('/^\d{16}$/', $nik)) {
                $existingByNik = Applicant::withTrashed()->where('nik', $nik)->first();
            }

            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $existingByEmail = Applicant::withTrashed()->whereRaw('lower(email) = ?', [$email])->first();
            }

            if ($nik === '') {
                $messages[] = 'NIK wajib diisi.';
            } elseif (! preg_match('/^\d{16}$/', $nik)) {
                $messages[] = 'NIK harus 16 digit angka.';
            } elseif (isset($seenNik[$nik])) {
                $messages[] = 'NIK duplikat di dalam berkas.';
            }

            if ($record['name'] === '') {
                $messages[] = 'Nama lengkap wajib diisi.';
            } elseif (mb_strlen($record['name']) > 150) {
                $messages[] = 'Nama lengkap maksimal 150 karakter.';
            }

            if ($email === '') {
                $messages[] = 'Email wajib diisi.';
            } elseif (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $messages[] = 'Format email tidak valid.';
            } elseif (isset($seenEmail[$email])) {
                $messages[] = 'Email duplikat di dalam berkas.';
            }

            if ($record['phone'] === '') {
                $messages[] = 'Nomor telepon wajib diisi.';
            } elseif (! preg_match('/^[0-9+\-\s()]{8,30}$/', $record['phone'])) {
                $messages[] = 'Format nomor telepon tidak valid.';
            }

            if ($record['whatsapp'] !== '' && ! preg_match('/^[0-9+\-\s()]{8,30}$/', $record['whatsapp'])) {
                $messages[] = 'Format nomor WhatsApp tidak valid.';
            }

            $gender = $this->normalizeGender($record['gender']);

            if ($record['gender'] !== '' && $gender === null) {
                $messages[] = 'Jenis kelamin harus L atau P.';
            }

            $birthDate = null;

            if ($record['birth_date'] !== '') {
                $birthDate = $this->normalizeDate($record['birth_date']);

                if ($birthDate === null || $birthDate >= date('Y-m-d')) {
                    $messages[] = 'Tanggal lahir harus format YYYY-MM-DD dan sebelum hari ini.';
                }
            }

            if ($record['citizenship'] === '') {
                $record['citizenship'] = 'WNI';
            }

            $educationLevel = $this->normalizeChoice($record['education_level'], (array) config('sim_serti.applicant_education_levels', []));

            if ($record['education_level'] !== '' && $educationLevel === null) {
                $messages[] = 'Pendidikan terakhir tidak dikenal.';
            }

            if ($record['graduation_year'] !== '') {
                $year = (int) $record['graduation_year'];

                if (! preg_match('/^\d{4}$/', $record['graduation_year']) || $year < 1950 || $year > (int) date('Y')) {
                    $messages[] = 'Tahun lulus harus berupa 4 digit antara 1950 dan tahun berjalan.';
                }
            }

            $employmentStatus = $this->normalizeChoice($record['employment_status'], (array) config('sim_serti.applicant_employment_statuses', []));

            if ($record['employment_status'] !== '' && $employmentStatus === null) {
                $messages[] = 'Status pekerjaan tidak dikenal.';
            }

            $action = 'create';
            $targetId = null;

            if ($nik !== '' && ! isset($seenNik[$nik]) && preg_match('/^\d{16}$/', $nik)) {
                $seenNik[$nik] = true;
            }

            if ($email !== '' && ! isset($seenEmail[$email]) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $seenEmail[$email] = true;
            }

            if ($existingByNik || $existingByEmail) {
                if ($mode === 'update_limited') {
                    if (! $existingByNik) {
                        $messages[] = 'Email sudah terdaftar di database; NIK tidak cocok untuk pembaruan.';
                    } elseif ($existingByEmail && (int) $existingByEmail->getKey() !== (int) $existingByNik->getKey()) {
                        $messages[] = 'Email sudah terdaftar di database pada asesi lain.';
                    } elseif ($isMitra && ! in_array((int) $existingByNik->getKey(), $allowedUpdateIds ?? [], true)) {
                        $messages[] = 'Data asesi berada di luar lingkup mitra Anda.';
                    } else {
                        $action = 'update';
                        $targetId = (int) $existingByNik->getKey();
                    }
                } else {
                    if ($existingByNik) {
                        $messages[] = 'NIK sudah terdaftar di database.';
                    }

                    if ($existingByEmail) {
                        $messages[] = 'Email sudah terdaftar di database.';
                    }
                }
            }

            if ($isMitra && $action === 'create') {
                $messages[] = 'Admin Mitra tidak dapat menambah asesi baru melalui impor.';
                $action = 'skip';
            }

            if ($messages !== []) {
                $errors[] = ['line' => $line, 'messages' => $messages];
            }

            $dataAttributes = [
                'nik' => $nik,
                'name' => $record['name'],
                'email' => $email,
                'phone' => $record['phone'],
                'whatsapp' => $record['whatsapp'] !== '' ? $record['whatsapp'] : null,
                'gender' => $gender,
                'birth_place' => $record['birth_place'] !== '' ? $record['birth_place'] : null,
                'birth_date' => $birthDate,
                'citizenship' => $record['citizenship'],
                'religion' => $record['religion'] !== '' ? $record['religion'] : null,
                'marital_status' => $record['marital_status'] !== '' ? $record['marital_status'] : null,
                'address' => $record['address'] !== '' ? $record['address'] : null,
                'province' => $record['province'] !== '' ? $record['province'] : null,
                'city' => $record['city'] !== '' ? $record['city'] : null,
                'district' => $record['district'] !== '' ? $record['district'] : null,
                'village' => $record['village'] !== '' ? $record['village'] : null,
                'postal_code' => $record['postal_code'] !== '' ? $record['postal_code'] : null,
                'education_level' => $educationLevel,
                'program_study' => $record['program_study'] !== '' ? $record['program_study'] : null,
                'graduation_year' => $record['graduation_year'] !== '' ? (int) $record['graduation_year'] : null,
                'diploma_number' => $record['diploma_number'] !== '' ? $record['diploma_number'] : null,
                'occupation' => $record['occupation'] !== '' ? $record['occupation'] : null,
                'employment_status' => $employmentStatus,
                'employment_field' => $record['employment_field'] !== '' ? $record['employment_field'] : null,
                'institution_name' => $record['institution_name'] !== '' ? $record['institution_name'] : null,
                'company_address' => $record['company_address'] !== '' ? $record['company_address'] : null,
                'position' => $record['position'] !== '' ? $record['position'] : null,
                'work_experience' => $record['work_experience'] !== '' ? $record['work_experience'] : null,
                'notes' => $record['notes'] !== '' ? $record['notes'] : null,
            ];

            $rows[] = [
                'line' => $line,
                'data' => $dataAttributes,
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
     * @param  array<string, mixed>  $data
     */
    private function createApplicantRow(array $data, ApplicantImportBatch $batch, User $actor, Request $request, bool $createAccount): Applicant
    {
        return DB::transaction(function () use ($data, $batch, $actor, $request, $createAccount): Applicant {
            $user = $createAccount ? $this->resolveOrCreateAccount($data, $batch, $actor, $request) : null;

            $attributes = array_merge([
                'citizenship' => 'WNI',
                'status' => EntityStatus::Active,
                'is_active' => true,
            ], $data);

            if ($user !== null) {
                $attributes['user_id'] = $user->getKey();
            }

            $applicant = Applicant::create($attributes);
            $this->statuses->refresh($applicant, false, true);

            $this->audit->record(
                $actor,
                'applicant.imported',
                $applicant,
                null,
                ApplicantDataMapper::auditValues($applicant) + [
                    'source' => 'csv_import',
                    'batch_token' => $batch->token,
                    'file_name' => $batch->original_name,
                    'account_linked' => $user !== null,
                ],
                "Asesi {$applicant->name} diimpor dari berkas {$batch->original_name}.",
                $request,
            );

            return $applicant;
        });
    }

    /**
     * Buat akun nonaktif + undangan aktivasi atau tautkan akun yang sesuai.
     *
     * @param  array<string, mixed>  $data
     */
    private function resolveOrCreateAccount(array $data, ApplicantImportBatch $batch, User $actor, Request $request): ?User
    {
        $email = strtolower(trim((string) ($data['email'] ?? '')));

        if ($email === '') {
            return null;
        }

        $existing = User::withTrashed()->whereRaw('lower(email) = ?', [$email])->first();

        if ($existing) {
            // Hanya tautkan akun ber-role asesi yang belum terhubung ke asesi lain.
            if (! $existing->hasRole(UserRole::Asesi->value) || $existing->trashed()) {
                return null;
            }

            $linkedElsewhere = Applicant::withTrashed()->where('user_id', $existing->getKey())->exists();

            return $linkedElsewhere ? null : $existing;
        }

        $user = User::create([
            'name' => (string) ($data['name'] ?? 'Asesi'),
            'email' => $email,
            'phone' => $data['phone'] ?? null,
            'password' => Str::random(64),
            'is_active' => false,
            'email_verified_at' => null,
        ]);

        // Role selalu ditentukan server, tidak pernah dari isi berkas.
        $user->assignRole(UserRole::Asesi->value);

        $this->invitations->issue($user, UserRole::Asesi->value, $actor, 'applicant_import', $request);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function applyLimitedUpdate(int $applicantId, array $data, ApplicantImportBatch $batch, User $actor, Request $request): ?Applicant
    {
        $query = Applicant::query()->whereKey($applicantId);

        if ($this->isMitra($actor)) {
            $query->whereIn('id', $this->scopedApplicantIds($actor));
        }

        $applicant = $query->first();

        if (! $applicant) {
            return null;
        }

        return DB::transaction(function () use ($applicant, $data, $batch, $actor, $request): Applicant {
            $updates = [];

            foreach (self::LIMITED_UPDATE_FIELDS as $field) {
                // Kolom kosong pada berkas tidak menghapus data yang sudah ada
                // (mencegah penimpaan diam-diam / kehilangan data).
                if (array_key_exists($field, $data) && $data[$field] !== null && $data[$field] !== '') {
                    $updates[$field] = $data[$field];
                }
            }

            $before = [];

            foreach ($updates as $field => $value) {
                $before[$field] = $applicant->{$field};
            }

            $applicant->fill($updates)->save();
            $this->statuses->refresh($applicant, false, true);

            $this->audit->record(
                $actor,
                'applicant.import_updated',
                $applicant,
                $before,
                ApplicantDataMapper::auditValues($applicant->fresh()) + [
                    'source' => 'csv_import',
                    'batch_token' => $batch->token,
                    'file_name' => $batch->original_name,
                    'updated_fields' => array_keys($updates),
                ],
                "Data terbatas asesi {$applicant->name} diperbarui melalui impor {$batch->original_name}.",
                $request,
            );

            return $applicant;
        });
    }

    private function isMitra(User $user): bool
    {
        return $user->hasRole(UserRole::AdminMitra->value) && ! $user->hasAnyRole([
            UserRole::Superadmin->value,
            UserRole::AdminLsp->value,
        ]);
    }

    /**
     * @return list<int>
     */
    private function scopedApplicantIds(User $user): array
    {
        return $this->scope->applicants($user)->pluck('id')->map(static fn ($id): int => (int) $id)->all();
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
            if ($field === '' || $field === null) {
                continue;
            }

            if (! is_numeric($index) || (int) $index < 0) {
                continue;
            }

            if ($columnCount > 0 && (int) $index >= $columnCount) {
                continue;
            }

            $field = in_array($field, self::HEADERS, true) ? $field : (self::ALIASES[$this->normalizeHeader((string) $field)] ?? null);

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

    private function normalizeMode(?string $mode, User $actor): string
    {
        $mode = in_array($mode, ['add_only', 'update_limited'], true) ? $mode : 'add_only';

        if ($this->isMitra($actor)) {
            return 'update_limited';
        }

        return $mode;
    }

    /**
     * @param  array<string, mixed>  $summary
     * @return array<string, mixed>
     */
    private function summaryForStorage(array $summary, string $token): array
    {
        return array_merge($summary, ['token' => $token]);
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

    private function normalizeGender(string $value): ?string
    {
        $value = strtolower(trim($value));

        if ($value === '') {
            return null;
        }

        if (in_array($value, ['l', 'laki-laki', 'laki laki', 'pria', 'male'], true)) {
            return 'L';
        }

        if (in_array($value, ['p', 'perempuan', 'wanita', 'female'], true)) {
            return 'P';
        }

        return null;
    }

    /**
     * @param  array<string, string>  $choices
     */
    private function normalizeChoice(string $value, array $choices): ?string
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        if (array_key_exists($value, $choices)) {
            return $value;
        }

        $lower = strtolower($value);

        if (array_key_exists($lower, $choices)) {
            return $lower;
        }

        foreach ($choices as $key => $label) {
            if (strtolower($key) === $lower || strtolower((string) $label) === $lower) {
                return (string) $key;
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
        } elseif (is_numeric($value) && (float) $value > 25569) {
            $days = (int) floor((float) $value);
            $date = (new \DateTimeImmutable('1899-12-30'))->modify("+{$days} days");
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
            'nik' => ApplicantDataMapper::maskNik($row['data']['nik'] ?? null),
            'name' => $row['data']['name'] ?? '',
            'email' => $row['data']['email'] ?? '',
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $reportRows
     */
    private function writeReport(ApplicantImportBatch $batch, array $reportRows): string
    {
        $handle = fopen('php://temp', 'r+');

        if ($handle === false) {
            throw new \RuntimeException('Tidak dapat membuat laporan impor.');
        }

        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, ['baris', 'status', 'aksi', 'pesan', 'nik', 'nama', 'email']);

        foreach ($reportRows as $row) {
            fputcsv($handle, [
                $row['line'],
                $row['status'],
                $row['action'],
                $this->safeCell((string) $row['message']),
                $row['nik'],
                $this->safeCell((string) $row['name']),
                $this->safeCell((string) $row['email']),
            ]);
        }

        rewind($handle);
        $content = (string) stream_get_contents($handle);
        fclose($handle);

        $path = 'applicants/imports/reports/'.$batch->token.'-result.csv';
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
