<?php

namespace App\Modules\SchemeManagement\Services;

use App\Enums\CompetencyUnitStatus;
use App\Models\User;
use App\Modules\SchemeManagement\Models\CompetencyUnit;
use App\Modules\SchemeManagement\Models\PerformanceCriterion;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CompetencyImportService
{
    /**
     * Satu baris CSV merepresentasikan satu KUK. Unit dan elemen yang sama
     * diulang pada beberapa baris dan dikelompokkan saat commit.
     *
     * @var list<string>
     */
    public const HEADERS = [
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

    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    /**
     * @return array{rows: list<array<string, mixed>>, row_count: int, error_count: int, unit_count: int, element_count: int, criteria_count: int, valid: bool, file_name: string}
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

            $missing = array_diff(self::HEADERS, $header);

            if ($missing !== []) {
                throw ValidationException::withMessages([
                    'file' => 'Header CSV tidak lengkap. Kolom yang hilang: '.implode(', ', $missing).'.',
                ]);
            }

            $indexes = array_flip($header);
            $schemes = Scheme::query()->pluck('id', 'code')
                ->mapWithKeys(fn ($id, $code) => [strtoupper((string) $code) => (int) $id])
                ->all();
            $existingUnits = CompetencyUnit::withTrashed()->pluck('code')
                ->map(fn ($code) => strtoupper((string) $code))
                ->all();
            $existingUnits = array_flip($existingUnits);

            $rows = [];
            $seenUnits = [];
            $seenUnitSchemes = [];
            $seenElements = [];
            $seenCriteria = [];
            $line = 1;
            $errorCount = 0;
            $unitKeys = [];
            $elementKeys = [];

            while (($data = fgetcsv($handle)) !== false) {
                $line++;

                if ($this->isEmptyRow($data)) {
                    continue;
                }

                $record = [];

                foreach (self::HEADERS as $field) {
                    $record[$field] = trim((string) ($data[$indexes[$field]] ?? ''));
                }

                $errors = [];
                $schemeCode = strtoupper($record['scheme_code']);
                $unitCode = strtoupper($record['unit_code']);
                $elementCode = $record['element_code'];
                $criteriaCode = $record['criteria_code'];
                $statusValue = $record['unit_status'] !== '' ? strtolower($record['unit_status']) : CompetencyUnitStatus::Active->value;

                if ($schemeCode === '') {
                    $errors[] = 'Kode skema wajib diisi.';
                } elseif (! isset($schemes[$schemeCode])) {
                    $errors[] = "Kode skema {$schemeCode} tidak ditemukan.";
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

                if ($criteriaCode === '') {
                    $errors[] = 'Kode/nomor KUK wajib diisi.';
                }

                if ($record['criteria_description'] === '') {
                    $errors[] = 'Deskripsi KUK wajib diisi.';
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

                if ($errors !== []) {
                    $errorCount++;
                }

                $rows[] = [
                    'line' => $line,
                    'scheme_code' => $schemeCode,
                    'scheme_id' => $schemes[$schemeCode] ?? null,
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
                    'criteria_description' => $record['criteria_description'],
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
            'unit_count' => count($unitKeys),
            'element_count' => count($elementKeys),
            'criteria_count' => count($rows),
            'valid' => $errorCount === 0,
            'file_name' => $file->getClientOriginalName(),
        ];
    }

    /**
     * @param  array{rows: list<array<string, mixed>>, valid?: bool, file_name?: string}  $payload
     * @return array{units: int, elements: int, criteria: int}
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

        return DB::transaction(function () use ($rows, $actor, $request, $payload): array {
            $units = [];
            $elements = [];
            $unitOrder = [];
            $elementOrder = [];
            $criteriaOrder = [];
            $firstUnit = null;
            $createdUnits = 0;
            $createdElements = 0;
            $createdCriteria = 0;

            foreach ($rows as $row) {
                $unitKey = $row['scheme_id'].'|'.$row['unit_code'];

                if (! isset($units[$unitKey])) {
                    $unitOrder[$row['scheme_id']] = ($unitOrder[$row['scheme_id']] ?? 0) + 1;
                    $status = CompetencyUnitStatus::from($row['unit_status']);

                    $unit = CompetencyUnit::create([
                        'scheme_id' => $row['scheme_id'],
                        'code' => $row['unit_code'],
                        'title' => $row['unit_title'],
                        'description' => $row['unit_description'],
                        'standard_reference' => $row['standard_reference'],
                        'standard_version' => $row['standard_version'],
                        'assessment_reference' => null,
                        'sort_order' => $unitOrder[$row['scheme_id']],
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

                $criteriaKey = $elementKey.'|'.$row['criteria_code'];
                $criteriaOrder[$elementKey] = ($criteriaOrder[$elementKey] ?? 0) + 1;

                PerformanceCriterion::create([
                    'competency_element_id' => $elements[$elementKey]->getKey(),
                    'code' => $row['criteria_code'],
                    'description' => $row['criteria_description'],
                    'sort_order' => $criteriaOrder[$elementKey],
                ]);

                $createdCriteria++;
            }

            if ($firstUnit) {
                $this->audit->record(
                    $actor,
                    'competency.imported',
                    $firstUnit,
                    null,
                    [
                        'file_name' => $payload['file_name'] ?? 'import.csv',
                        'units' => $createdUnits,
                        'elements' => $createdElements,
                        'criteria' => $createdCriteria,
                    ],
                    "Import unit kompetensi selesai: {$createdUnits} unit, {$createdElements} elemen, {$createdCriteria} KUK.",
                    $request,
                );
            }

            return [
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
}
