<?php

namespace App\Modules\Applicants\Services;

use App\Enums\EntityStatus;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Applicants\Jobs\ProcessApplicantImportJob;
use App\Modules\Applicants\Models\ApplicantImportBatch;
use App\Modules\Applicants\Support\ApplicantDataMapper;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicantImportService
{
    /** @var list<string> */
    public const HEADERS = [
        'nik',
        'name',
        'email',
        'phone',
        'whatsapp',
        'gender',
        'birth_place',
        'birth_date',
        'citizenship',
        'religion',
        'marital_status',
        'address',
        'province',
        'city',
        'district',
        'village',
        'postal_code',
        'education_level',
        'program_study',
        'graduation_year',
        'diploma_number',
        'occupation',
        'employment_status',
        'employment_field',
        'institution_name',
        'company_address',
        'position',
        'work_experience',
        'notes',
    ];

    public function __construct(
        private readonly AuditLogService $audit,
        private readonly ApplicantProfileStatusService $statuses,
    ) {}

    public function template(): string
    {
        return implode(',', self::HEADERS)."\r\n";
    }

    /**
     * @return array{batch: ApplicantImportBatch, rows: list<array<string, mixed>>, summary: array<string, int|bool>}
     */
    public function preview(UploadedFile $file, User $actor, Request $request): array
    {
        $parsed = $this->parseFile($file->getRealPath());
        $token = Str::random(48);
        $path = 'applicants/imports/'.$token.'.csv';
        $contents = file_get_contents($file->getRealPath());

        if ($contents === false) {
            throw ValidationException::withMessages(['file' => 'Berkas CSV tidak dapat dibaca.']);
        }

        Storage::disk('local')->put($path, $contents);

        $validRows = count(array_filter($parsed['rows'], static fn (array $row): bool => $row['errors'] === []));
        $batch = ApplicantImportBatch::create([
            'token' => $token,
            'user_id' => $actor->getKey(),
            'original_name' => basename((string) $file->getClientOriginalName()),
            'disk' => 'local',
            'path' => $path,
            'status' => 'preview',
            'total_rows' => count($parsed['rows']),
            'error_rows' => count($parsed['rows']) - $validRows,
            'errors' => $parsed['errors'],
            'summary' => [
                'valid_rows' => $validRows,
                'invalid_rows' => count($parsed['rows']) - $validRows,
                'total_rows' => count($parsed['rows']),
            ],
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
                'valid_rows' => $validRows,
            ],
            'Pratinjau impor data asesi dibuat.',
            $request,
        );

        return [
            'batch' => $batch,
            'rows' => $parsed['rows'],
            'summary' => [
                'total_rows' => count($parsed['rows']),
                'valid_rows' => $validRows,
                'invalid_rows' => count($parsed['rows']) - $validRows,
                'token' => $token,
            ],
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

        if ($batch->total_rows > $threshold) {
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

        $contents = Storage::disk('local')->get($batch->path);

        if ($contents === null) {
            $batch->forceFill([
                'status' => 'failed',
                'errors' => [['line' => 0, 'messages' => ['Berkas impor tidak ditemukan pada penyimpanan privat.']]],
                'completed_at' => now(),
            ])->save();

            return $batch;
        }

        $temp = tempnam(sys_get_temp_dir(), 'applicant_import_');

        if ($temp === false) {
            throw ValidationException::withMessages(['file' => 'Tidak dapat memproses berkas impor.']);
        }

        file_put_contents($temp, $contents);

        try {
            $parsed = $this->parseFile($temp);
        } finally {
            @unlink($temp);
        }

        $imported = 0;
        $skipped = 0;
        $errors = $parsed['errors'];

        foreach ($parsed['rows'] as $row) {
            if ($row['errors'] !== []) {
                $skipped++;

                continue;
            }

            try {
                $applicant = Applicant::create(array_merge([
                    'citizenship' => 'WNI',
                    'status' => EntityStatus::Active,
                    'is_active' => true,
                ], $row['data']));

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
                    ],
                    "Asesi {$applicant->name} diimpor dari berkas {$batch->original_name}.",
                    $request,
                );

                $imported++;
            } catch (QueryException) {
                $skipped++;
                $errors[] = ['line' => $row['line'], 'messages' => ['Data duplikat atau melanggar constraint database; baris dilewati.']];
            }
        }

        $batch->forceFill([
            'status' => 'completed',
            'imported_rows' => $imported,
            'skipped_rows' => $skipped,
            'error_rows' => count($errors),
            'errors' => $errors,
            'summary' => [
                'total_rows' => count($parsed['rows']),
                'imported_rows' => $imported,
                'skipped_rows' => $skipped,
                'error_rows' => count($errors),
            ],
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
                'skipped_rows' => $skipped,
                'error_rows' => count($errors),
            ],
            "Impor data asesi dikonfirmasi: {$imported} dibuat, {$skipped} dilewati.",
            $request,
        );

        return $batch->fresh();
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
     * @return array{rows: list<array<string, mixed>>, errors: list<array{line: int, messages: list<string>}>}
     */
    private function parseFile(string $realPath): array
    {
        $handle = fopen($realPath, 'r');

        if ($handle === false) {
            throw ValidationException::withMessages(['file' => 'Berkas CSV tidak dapat dibaca.']);
        }

        try {
            $header = fgetcsv($handle);

            if ($header === false) {
                throw ValidationException::withMessages(['file' => 'Berkas CSV kosong atau tidak memiliki header.']);
            }

            $header = array_map(static function ($value, $index): string {
                $value = trim((string) $value);

                if ($index === 0) {
                    $value = preg_replace('/^\xEF\xBB\xBF/', '', $value) ?? $value;
                }

                return strtolower($value);
            }, $header, array_keys($header));

            $missing = array_diff(self::HEADERS, $header);

            if ($missing !== []) {
                throw ValidationException::withMessages([
                    'file' => 'Header CSV tidak lengkap. Kolom yang hilang: '.implode(', ', $missing).'.',
                ]);
            }

            $indexes = array_flip($header);
            $existingNik = array_flip(Applicant::withTrashed()->whereNotNull('nik')->pluck('nik')->map(static fn ($v): string => (string) $v)->all());
            $existingEmails = array_flip(Applicant::withTrashed()->whereNotNull('email')->pluck('email')->map(static fn ($v): string => strtolower((string) $v))->all());
            $seenNik = [];
            $seenEmails = [];
            $rows = [];
            $errors = [];
            $line = 1;

            while (($data = fgetcsv($handle)) !== false) {
                $line++;

                if ($data === [null] || array_filter($data, static fn ($v): bool => trim((string) $v) !== '') === []) {
                    continue;
                }

                $record = [];

                foreach (self::HEADERS as $field) {
                    $record[$field] = trim((string) ($data[$indexes[$field]] ?? ''));
                }

                $messages = [];
                $nik = preg_replace('/\s+/', '', $record['nik']) ?? $record['nik'];
                $email = strtolower($record['email']);

                if ($nik === '') {
                    $messages[] = 'NIK wajib diisi.';
                } elseif (! preg_match('/^\d{16}$/', $nik)) {
                    $messages[] = 'NIK harus 16 digit angka.';
                } elseif (isset($existingNik[$nik])) {
                    $messages[] = 'NIK sudah terdaftar di database.';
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
                } elseif (isset($existingEmails[$email])) {
                    $messages[] = 'Email sudah terdaftar di database.';
                } elseif (isset($seenEmails[$email])) {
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

                if ($record['gender'] !== '' && ! in_array($record['gender'], ['L', 'P'], true)) {
                    $messages[] = 'Jenis kelamin harus L atau P.';
                }

                if ($record['birth_date'] !== '') {
                    $date = strtotime($record['birth_date']);

                    if ($date === false || date('Y-m-d', $date) >= date('Y-m-d')) {
                        $messages[] = 'Tanggal lahir harus format YYYY-MM-DD dan sebelum hari ini.';
                    }
                }

                if ($record['citizenship'] === '') {
                    $record['citizenship'] = 'WNI';
                }

                if ($record['education_level'] !== '' && ! array_key_exists($record['education_level'], (array) config('sim_serti.applicant_education_levels', []))) {
                    $messages[] = 'Pendidikan terakhir tidak dikenal.';
                }

                if ($record['graduation_year'] !== '') {
                    $year = (int) $record['graduation_year'];

                    if (! preg_match('/^\d{4}$/', $record['graduation_year']) || $year < 1950 || $year > (int) date('Y')) {
                        $messages[] = 'Tahun lulus harus berupa 4 digit antara 1950 dan tahun berjalan.';
                    }
                }

                if ($record['employment_status'] !== '' && ! array_key_exists($record['employment_status'], (array) config('sim_serti.applicant_employment_statuses', []))) {
                    $messages[] = 'Status pekerjaan tidak dikenal.';
                }

                if ($nik !== '' && ! isset($seenNik[$nik])) {
                    $seenNik[$nik] = true;
                }

                if ($email !== '' && ! isset($seenEmails[$email])) {
                    $seenEmails[$email] = true;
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
                    'gender' => $record['gender'] !== '' ? $record['gender'] : null,
                    'birth_place' => $record['birth_place'] !== '' ? $record['birth_place'] : null,
                    'birth_date' => $record['birth_date'] !== '' ? $record['birth_date'] : null,
                    'citizenship' => $record['citizenship'],
                    'religion' => $record['religion'] !== '' ? $record['religion'] : null,
                    'marital_status' => $record['marital_status'] !== '' ? $record['marital_status'] : null,
                    'address' => $record['address'] !== '' ? $record['address'] : null,
                    'province' => $record['province'] !== '' ? $record['province'] : null,
                    'city' => $record['city'] !== '' ? $record['city'] : null,
                    'district' => $record['district'] !== '' ? $record['district'] : null,
                    'village' => $record['village'] !== '' ? $record['village'] : null,
                    'postal_code' => $record['postal_code'] !== '' ? $record['postal_code'] : null,
                    'education_level' => $record['education_level'] !== '' ? $record['education_level'] : null,
                    'program_study' => $record['program_study'] !== '' ? $record['program_study'] : null,
                    'graduation_year' => $record['graduation_year'] !== '' ? (int) $record['graduation_year'] : null,
                    'diploma_number' => $record['diploma_number'] !== '' ? $record['diploma_number'] : null,
                    'occupation' => $record['occupation'] !== '' ? $record['occupation'] : null,
                    'employment_status' => $record['employment_status'] !== '' ? $record['employment_status'] : null,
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
                ];
            }
        } finally {
            fclose($handle);
        }

        return ['rows' => $rows, 'errors' => $errors];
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
