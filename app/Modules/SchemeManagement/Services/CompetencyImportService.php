<?php

namespace App\Modules\SchemeManagement\Services;

use App\Enums\CompetencyUnitStatus;
use App\Enums\SchemeStatus;
use App\Models\User;
use App\Modules\SchemeManagement\Models\CompetencyUnit;
use App\Modules\SchemeManagement\Models\PerformanceCriterion;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\UserManagement\Services\AuditLogService;
use DateTimeImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CompetencyImportService
{
    /**
     * Kolom inti yang wajib ada pada header CSV. Satu baris CSV mewakili satu
     * KUK (atau satu elemen bila kolom KUK dikosongkan). Unit dan elemen yang
     * sama diulang pada beberapa baris dan dikelompokkan saat commit.
     *
     * @var list<string>
     */
    public const REQUIRED_HEADERS = [
        'scheme_code',
        'unit_code',
        'unit_title',
        'unit_description',
        'standard_reference',
        'standard_version',
        'unit_status',
        'element_code',
        'element_title',
        'element_description',
        'criteria_code',
        'criteria_description',
    ];

    /**
     * Kolom opsional untuk membuat skema baru sekaligus dalam berkas import.
     * Bila `scheme_code` sudah terdaftar, kolom ini diabaikan (create-only).
     *
     * @var list<string>
     */
    public const SCHEME_HEADERS = [
        'scheme_name',
        'scheme_type',
        'scheme_version',
        'scheme_description',
        'scheme_requirements',
        'scheme_document_number',
        'scheme_effective_from',
        'scheme_effective_until',
    ];

    /**
     * Seluruh header yang dikenali (wajib + opsional) untuk template dan export.
     *
     * @var list<string>
     */
    public const HEADERS = [
        ...self::REQUIRED_HEADERS,
        ...self::SCHEME_HEADERS,
    ];

    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    /**
     * @return array{rows: list<array<string, mixed>>, row_count: int, error_count: int, scheme_count: int, unit_count: int, element_count: int, criteria_count: int, valid: bool, file_name: string}
     */
    public function preview(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');

        if ($handle === false) {
            throw ValidationException::withMessages(['file' => 'Berkas CSV tidak dapat dibaca.']);
        }

        try {
            $header = fgetcsv($handle);

            if ($header === false) {
                throw ValidationException::withMessages(['file' => 'Berkas CSV kosong atau tidak memiliki header.']);
            }

            $header = array_map(function ($value, $index): string {
                $value = trim((string) $value);

                if ($index === 0) {
                    $value = preg_replace('/^\xEF\xBB\xBF/', '', $value) ?? $value;
                }

                return strtolower($value);
            }, $header, array_keys($header));

            $missing = array_diff(self::REQUIRED_HEADERS, $header);

            if ($missing !== []) {
                throw ValidationException::withMessages([
                    'file' => 'Header CSV tidak lengkap. Kolom yang hilang: '.implode(', ', $missing).'.',
                ]);
            }

            $indexes = array_flip($header);
            $schemes = [];

            foreach (Scheme::withTrashed()->get(['id', 'code', 'deleted_at']) as $scheme) {
                $schemes[strtoupper((string) $scheme->code)] = [
                    'id' => (int) $scheme->id,
                    'trashed' => $scheme->deleted_at !== null,
                ];
            }

            $existingUnits = CompetencyUnit::withTrashed()->pluck('code')
                ->map(fn ($code) => strtoupper((string) $code))
                ->all();
            $existingUnits = array_flip($existingUnits);

            $schemeTypes = array_keys(config('sim_serti.scheme_types', []));

            $rows = [];
            $seenUnits = [];
            $seenUnitSchemes = [];
            $seenElements = [];
            $seenCriteria = [];
            $seenSchemeSpecs = [];
            $line = 1;
            $errorCount = 0;
            $criteriaCount = 0;
            $unitKeys = [];
            $elementKeys = [];
            $newSchemeCodes = [];

            while (($data = fgetcsv($handle)) !== false) {
                $line++;

                if ($this->isEmptyRow($data)) {
                    continue;
                }

                $record = [];

                foreach (self::HEADERS as $field) {
                    $index = $indexes[$field] ?? null;
                    $record[$field] = trim((string) ($index !== null ? ($data[$index] ?? '') : ''));
                }

                $errors = [];
                $schemeCode = strtoupper($record['scheme_code']);
                $unitCode = strtoupper($record['unit_code']);
                $elementCode = $record['element_code'];
                $criteriaCode = $record['criteria_code'];
                $statusValue = $record['unit_status'] !== '' ? strtolower($record['unit_status']) : CompetencyUnitStatus::Active->value;

                $schemeType = strtolower($record['scheme_type']);
                $schemeVersion = $record['scheme_version'] !== '' ? $record['scheme_version'] : '1.0';
                $schemeDescription = $record['scheme_description'];
                $schemeRequirements = $record['scheme_requirements'];
                $schemeDocumentNumber = $record['scheme_document_number'];
                $effectiveFrom = $record['scheme_effective_from'];
                $effectiveUntil = $record['scheme_effective_until'];

                $schemeId = null;
                $schemeIsNew = false;
                $schemeName = $record['scheme_name'];

                if ($schemeCode === '') {
                    $errors[] = 'Kode skema wajib diisi.';
                } elseif (isset($schemes[$schemeCode])) {
                    if ($schemes[$schemeCode]['trashed']) {
                        $errors[] = "Kode skema {$schemeCode} sudah digunakan pada data arsip dan tidak dapat diimpor ulang.";
                    } else {
                        $schemeId = $schemes[$schemeCode]['id'];
                        // Metadata skema hanya dipakai untuk membuat skema baru.
                        $schemeName = '';
                        $schemeType = '';
                        $schemeVersion = '';
                        $schemeDescription = '';
                        $schemeRequirements = '';
                        $schemeDocumentNumber = '';
                        $effectiveFrom = '';
                        $effectiveUntil = '';
                    }
                } else {
                    $rawMeta = [
                        'name' => $record['scheme_name'],
                        'type' => strtolower($record['scheme_type']),
                        'version' => $record['scheme_version'],
                        'description' => $record['scheme_description'],
                        'requirements' => $record['scheme_requirements'],
                        'document_number' => $record['scheme_document_number'],
                        'effective_from' => $record['scheme_effective_from'],
                        'effective_until' => $record['scheme_effective_until'],
                    ];

                    if (isset($seenSchemeSpecs[$schemeCode])) {
                        // Baris berikutnya boleh mengosongkan metadata dan mewarisi baris pertama.
                        foreach ($rawMeta as $key => $value) {
                            $stored = $seenSchemeSpecs[$schemeCode][$key];

                            if ($value === '') {
                                $rawMeta[$key] = $stored;
                            } elseif ($stored !== '' && $value !== $stored) {
                                $errors[] = "Data skema {$schemeCode} berbeda antar baris dalam berkas.";
                            }
                        }
                    }

                    if ($rawMeta['name'] === '') {
                        $errors[] = "Kode skema {$schemeCode} tidak ditemukan dan nama skema belum diisi untuk membuat skema baru.";
                    } else {
                        $schemeIsNew = true;
                        $schemeName = $rawMeta['name'];
                        $schemeType = $rawMeta['type'];
                        $schemeVersion = $rawMeta['version'] !== '' ? $rawMeta['version'] : '1.0';
                        $schemeDescription = $rawMeta['description'];
                        $schemeRequirements = $rawMeta['requirements'];
                        $schemeDocumentNumber = $rawMeta['document_number'];
                        $effectiveFrom = $rawMeta['effective_from'];
                        $effectiveUntil = $rawMeta['effective_until'];

                        $seenSchemeSpecs[$schemeCode] = [
                            ...$rawMeta,
                            'version' => $schemeVersion,
                        ];

                        if (mb_strlen($schemeName) > 255) {
                            $errors[] = 'Nama skema maksimal 255 karakter.';
                        }

                        if ($schemeType !== '' && ! in_array($schemeType, $schemeTypes, true)) {
                            $errors[] = 'Jenis skema harus salah satu dari: '.implode(', ', $schemeTypes).'.';
                        }

                        if (! preg_match('/^[A-Za-z0-9._-]+$/', $schemeVersion)) {
                            $errors[] = 'Versi skema hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.';
                        } elseif (mb_strlen($schemeVersion) > 20) {
                            $errors[] = 'Versi skema maksimal 20 karakter.';
                        }

                        if (mb_strlen($schemeDescription) > 5000) {
                            $errors[] = 'Deskripsi skema maksimal 5000 karakter.';
                        }

                        if (mb_strlen($schemeRequirements) > 5000) {
                            $errors[] = 'Persyaratan skema maksimal 5000 karakter.';
                        }

                        if (mb_strlen($schemeDocumentNumber) > 100) {
                            $errors[] = 'Nomor dokumen skema maksimal 100 karakter.';
                        }

                        if ($effectiveFrom !== '' && ! $this->isValidDate($effectiveFrom)) {
                            $errors[] = 'Tanggal mulai berlaku skema harus berformat YYYY-MM-DD.';
                        }

                        if ($effectiveUntil !== '' && ! $this->isValidDate($effectiveUntil)) {
                            $errors[] = 'Tanggal akhir berlaku skema harus berformat YYYY-MM-DD.';
                        }

                        if ($effectiveFrom !== '' && $effectiveUntil !== ''
                            && $this->isValidDate($effectiveFrom) && $this->isValidDate($effectiveUntil)
                            && $effectiveUntil < $effectiveFrom) {
                            $errors[] = 'Tanggal akhir berlaku skema tidak boleh sebelum tanggal mulai berlaku.';
                        }

                        $newSchemeCodes[$schemeCode] = true;
                    }
                }

                if ($unitCode === '') {
                    $errors[] = 'Kode unit wajib diisi.';
                } elseif (! preg_match('/^[A-Z0-9_.-]+$/', $unitCode)) {
                    $errors[] = 'Kode unit hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.';
                } elseif (isset($existingUnits[$unitCode])) {
                    $errors[] = "Kode unit {$unitCode} sudah digunakan pada database.";
                }

                if ($record['unit_title'] === '') {
                    $errors[] = 'Judul unit wajib diisi.';
                }

                if ($elementCode === '') {
                    $errors[] = 'Kode/nomor elemen wajib diisi.';
                }

                if ($record['element_title'] === '') {
                    $errors[] = 'Judul elemen wajib diisi.';
                }

                if ($criteriaCode !== '' && $record['criteria_description'] === '') {
                    $errors[] = 'Deskripsi KUK wajib diisi bila kode KUK diisi.';
                }

                if ($criteriaCode === '' && $record['criteria_description'] !== '') {
                    $errors[] = 'Kode/nomor KUK wajib diisi bila deskripsi KUK diisi.';
                }

                if (! in_array($statusValue, CompetencyUnitStatus::values(), true)) {
                    $errors[] = 'Status unit harus aktif atau nonaktif.';
                }

                if ($unitCode !== '' && $record['unit_title'] !== '') {
                    $unitKey = $schemeCode.'|'.$unitCode;
                    $unitKeys[$unitKey] = true;

                    if (isset($seenUnitSchemes[$unitCode]) && $seenUnitSchemes[$unitCode] !== $schemeCode) {
                        $errors[] = "Kode unit {$unitCode} digunakan pada lebih dari satu skema dalam berkas.";
                    }

                    $seenUnitSchemes[$unitCode] = $schemeCode;

                    if (isset($seenUnits[$unitKey]) && $seenUnits[$unitKey] !== $record['unit_title']) {
                        $errors[] = 'Judul unit untuk kode yang sama berbeda dalam berkas.';
                    }

                    $seenUnits[$unitKey] = $record['unit_title'];

                    if ($elementCode !== '' && $record['element_title'] !== '') {
                        $elementKey = $unitKey.'|'.$elementCode;
                        $elementKeys[$elementKey] = true;

                        if (isset($seenElements[$elementKey]) && $seenElements[$elementKey] !== $record['element_title']) {
                            $errors[] = 'Judul elemen untuk kode yang sama berbeda dalam berkas.';
                        }

                        $seenElements[$elementKey] = $record['element_title'];

                        if ($criteriaCode !== '') {
                            $criteriaKey = $elementKey.'|'.$criteriaCode;

                            if (isset($seenCriteria[$criteriaKey])) {
                                $errors[] = "Kode KUK {$criteriaCode} duplikat pada elemen yang sama dalam berkas.";
                            }

                            $seenCriteria[$criteriaKey] = true;
                        }
                    }
                }

                if ($criteriaCode !== '' && $record['criteria_description'] !== '') {
                    $criteriaCount++;
                }

                if ($errors !== []) {
                    $errorCount++;
                }

                $rows[] = [
                    'line' => $line,
                    'scheme_code' => $schemeCode,
                    'scheme_id' => $schemeId,
                    'scheme_is_new' => $schemeIsNew,
                    'scheme_name' => $schemeName,
                    'scheme_type' => $schemeType,
                    'scheme_version' => $schemeVersion,
                    'scheme_description' => $schemeDescription !== '' ? $schemeDescription : null,
                    'scheme_requirements' => $schemeRequirements !== '' ? $schemeRequirements : null,
                    'scheme_document_number' => $schemeDocumentNumber !== '' ? $schemeDocumentNumber : null,
                    'scheme_effective_from' => $effectiveFrom !== '' ? $effectiveFrom : null,
                    'scheme_effective_until' => $effectiveUntil !== '' ? $effectiveUntil : null,
                    'unit_code' => $unitCode,
                    'unit_title' => $record['unit_title'],
                    'unit_description' => $record['unit_description'] !== '' ? $record['unit_description'] : null,
                    'standard_reference' => $record['standard_reference'] !== '' ? $record['standard_reference'] : null,
                    'standard_version' => $record['standard_version'] !== '' ? $record['standard_version'] : null,
                    'unit_status' => $statusValue,
                    'element_code' => $elementCode,
                    'element_title' => $record['element_title'],
                    'element_description' => $record['element_description'] !== '' ? $record['element_description'] : null,
                    'criteria_code' => $criteriaCode,
                    'criteria_description' => $record['criteria_description'] !== '' ? $record['criteria_description'] : null,
                    'errors' => $errors,
                ];
            }
        } finally {
            fclose($handle);
        }

        if ($rows === []) {
            throw ValidationException::withMessages(['file' => 'Berkas CSV tidak memiliki baris data.']);
        }

        return [
            'rows' => $rows,
            'row_count' => count($rows),
            'error_count' => $errorCount,
            'scheme_count' => count($newSchemeCodes),
            'unit_count' => count($unitKeys),
            'element_count' => count($elementKeys),
            'criteria_count' => $criteriaCount,
            'valid' => $errorCount === 0,
            'file_name' => $file->getClientOriginalName(),
        ];
    }

    /**
     * @param  array{rows: list<array<string, mixed>>, valid?: bool, file_name?: string}  $payload
     * @return array{schemes: int, units: int, elements: int, criteria: int}
     */
    public function commit(array $payload, User $actor, Request $request): array
    {
        $rows = $payload['rows'] ?? [];

        if ($rows === [] || ! ($payload['valid'] ?? false)) {
            throw ValidationException::withMessages([
                'import' => 'Data import belum valid. Perbaiki kesalahan pada pratinjau sebelum menyimpan.',
            ]);
        }

        $unitCodes = collect($rows)->pluck('unit_code')->unique()->values()->all();
        $duplicates = CompetencyUnit::withTrashed()->whereIn('code', $unitCodes)->pluck('code')->all();

        if ($duplicates !== []) {
            throw ValidationException::withMessages([
                'import' => 'Kode unit berikut sudah digunakan: '.implode(', ', $duplicates).'. Unggah ulang berkas setelah memperbaikinya.',
            ]);
        }

        $newSchemeCodes = collect($rows)
            ->filter(fn (array $row): bool => ($row['scheme_is_new'] ?? false) === true)
            ->pluck('scheme_code')
            ->unique()
            ->values()
            ->all();

        if ($newSchemeCodes !== []) {
            $duplicateSchemes = Scheme::withTrashed()->whereIn('code', $newSchemeCodes)->pluck('code')->all();

            if ($duplicateSchemes !== []) {
                throw ValidationException::withMessages([
                    'import' => 'Kode skema berikut sudah digunakan: '.implode(', ', $duplicateSchemes).'. Unggah ulang berkas setelah memperbaikinya.',
                ]);
            }
        }

        return DB::transaction(function () use ($rows, $actor, $request, $payload): array {
            $schemes = [];
            $units = [];
            $elements = [];
            $unitOrder = [];
            $elementOrder = [];
            $criteriaOrder = [];
            $firstUnit = null;
            $createdSchemes = 0;
            $createdUnits = 0;
            $createdElements = 0;
            $createdCriteria = 0;

            foreach ($rows as $row) {
                $schemeCode = $row['scheme_code'];

                if (! isset($schemes[$schemeCode])) {
                    if (($row['scheme_is_new'] ?? false) === true) {
                        $scheme = Scheme::create([
                            'code' => $schemeCode,
                            'name' => $row['scheme_name'],
                            'type' => $row['scheme_type'] !== '' ? $row['scheme_type'] : null,
                            'description' => $row['scheme_description'] ?? null,
                            'requirements' => $row['scheme_requirements'] ?? null,
                            'document_number' => $row['scheme_document_number'] ?? null,
                            'version' => $row['scheme_version'] !== '' ? $row['scheme_version'] : '1.0',
                            'status' => SchemeStatus::Draft,
                            'effective_from' => $row['scheme_effective_from'] ?? null,
                            'effective_until' => $row['scheme_effective_until'] ?? null,
                            'is_active' => false,
                            'published_at' => null,
                        ]);

                        $scheme->versions()->create([
                            'scheme_id' => $scheme->getKey(),
                            'version' => $scheme->version,
                            'code' => $scheme->code,
                            'name' => $scheme->name,
                            'type' => $scheme->type,
                            'description' => $scheme->description,
                            'requirements' => $scheme->requirements,
                            'document_number' => $scheme->document_number,
                            'effective_from' => $scheme->effective_from,
                            'effective_until' => $scheme->effective_until,
                            'review_date' => $scheme->review_date,
                            'change_reason' => 'Versi awal saat skema dibuat melalui import.',
                            'created_by' => $actor->getKey(),
                            'is_current' => true,
                        ]);

                        $this->audit->record(
                            $actor,
                            'scheme.created',
                            $scheme,
                            null,
                            [
                                'code' => $scheme->code,
                                'name' => $scheme->name,
                                'type' => $scheme->type,
                                'version' => $scheme->version,
                                'status' => SchemeStatus::Draft->value,
                                'source' => 'import',
                            ],
                            "Skema {$scheme->name} dibuat melalui import dengan status draft.",
                            $request,
                        );

                        $createdSchemes++;
                    } else {
                        $scheme = Scheme::query()->findOrFail((int) $row['scheme_id']);
                    }

                    $schemes[$schemeCode] = $scheme;
                }

                $scheme = $schemes[$schemeCode];
                $unitKey = $scheme->getKey().'|'.$row['unit_code'];

                if (! isset($units[$unitKey])) {
                    $unitOrder[$scheme->getKey()] = ($unitOrder[$scheme->getKey()] ?? 0) + 1;
                    $status = CompetencyUnitStatus::from($row['unit_status']);

                    $unit = CompetencyUnit::create([
                        'scheme_id' => $scheme->getKey(),
                        'code' => $row['unit_code'],
                        'title' => $row['unit_title'],
                        'description' => $row['unit_description'],
                        'standard_reference' => $row['standard_reference'],
                        'standard_version' => $row['standard_version'],
                        'assessment_reference' => null,
                        'sort_order' => $unitOrder[$scheme->getKey()],
                        'status' => $status,
                        'is_active' => $status->isOperational(),
                        'created_by' => $actor->getKey(),
                        'updated_by' => $actor->getKey(),
                    ]);

                    $units[$unitKey] = $unit;
                    $firstUnit ??= $unit;
                    $createdUnits++;
                }

                $elementKey = $unitKey.'|'.$row['element_code'];

                if (! isset($elements[$elementKey])) {
                    $elementOrder[$unitKey] = ($elementOrder[$unitKey] ?? 0) + 1;

                    $element = $units[$unitKey]->elements()->create([
                        'code' => $row['element_code'],
                        'title' => $row['element_title'],
                        'description' => $row['element_description'],
                        'sort_order' => $elementOrder[$unitKey],
                    ]);

                    $elements[$elementKey] = $element;
                    $createdElements++;
                }

                if (($row['criteria_code'] ?? '') !== '') {
                    $criteriaOrder[$elementKey] = ($criteriaOrder[$elementKey] ?? 0) + 1;

                    PerformanceCriterion::create([
                        'competency_element_id' => $elements[$elementKey]->getKey(),
                        'code' => $row['criteria_code'],
                        'description' => $row['criteria_description'],
                        'sort_order' => $criteriaOrder[$elementKey],
                    ]);

                    $createdCriteria++;
                }
            }

            if ($firstUnit) {
                $this->audit->record(
                    $actor,
                    'competency.imported',
                    $firstUnit,
                    null,
                    [
                        'file_name' => $payload['file_name'] ?? 'import.csv',
                        'schemes' => $createdSchemes,
                        'units' => $createdUnits,
                        'elements' => $createdElements,
                        'criteria' => $createdCriteria,
                    ],
                    "Import skema/unit kompetensi selesai: {$createdSchemes} skema, {$createdUnits} unit, {$createdElements} elemen, {$createdCriteria} KUK.",
                    $request,
                );
            }

            return [
                'schemes' => $createdSchemes,
                'units' => $createdUnits,
                'elements' => $createdElements,
                'criteria' => $createdCriteria,
            ];
        });
    }

    /**
     * @param  list<string|null>  $row
     */
    private function isEmptyRow(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }

    private function isValidDate(string $value): bool
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date instanceof DateTimeImmutable && $date->format('Y-m-d') === $value;
    }
}
