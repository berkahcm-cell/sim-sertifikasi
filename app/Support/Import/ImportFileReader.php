<?php

namespace App\Support\Import;

use Generator;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use XMLReader;
use ZipArchive;

/**
 * Pembaca berkas impor CSV/XLSX yang membaca baris secara streaming.
 *
 * CSV dibaca dengan fgetcsv per baris. XLSX diekstrak worksheet-nya ke berkas
 * sementara lalu diparse dengan XMLReader sehingga isi berkas besar tidak
 * dimuat seluruhnya ke memori aplikasi.
 */
class ImportFileReader
{
    /** @var list<string> */
    public const ALLOWED_EXTENSIONS = ['csv', 'txt', 'xlsx'];

    public function validateUpload(UploadedFile $file, int $maxKb, array $allowedExtensions = self::ALLOWED_EXTENSIONS): string
    {
        if (! $file->isValid()) {
            throw ValidationException::withMessages(['file' => 'Berkas gagal diunggah.']);
        }

        $extension = strtolower((string) $file->getClientOriginalExtension());

        if (! in_array($extension, $allowedExtensions, true)) {
            throw ValidationException::withMessages([
                'file' => 'Ekstensi berkas tidak didukung. Gunakan '.implode(', ', array_map('strtoupper', $allowedExtensions)).'.',
            ]);
        }

        $maxBytes = max(1, $maxKb) * 1024;

        if ((int) $file->getSize() > $maxBytes) {
            throw ValidationException::withMessages([
                'file' => 'Ukuran berkas melebihi batas maksimal '.$maxKb.' KB.',
            ]);
        }

        if ((int) $file->getSize() === 0) {
            throw ValidationException::withMessages(['file' => 'Berkas impor kosong.']);
        }

        $mime = strtolower((string) ($file->getMimeType() ?? ''));
        $allowedMimes = $extension === 'xlsx'
            ? [
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'application/zip',
                'application/octet-stream',
            ]
            : [
                'text/csv',
                'text/plain',
                'text/x-csv',
                'application/csv',
                'application/vnd.ms-excel',
                'application/octet-stream',
            ];

        if (! in_array($mime, $allowedMimes, true)) {
            throw ValidationException::withMessages([
                'file' => 'Tipe MIME berkas ('.$mime.') tidak sesuai dengan ekstensi '.strtoupper($extension).'.',
            ]);
        }

        if ($extension === 'xlsx') {
            $zip = new ZipArchive();

            if ($zip->open($file->getRealPath()) !== true) {
                throw ValidationException::withMessages([
                    'file' => 'Struktur berkas XLSX tidak valid atau rusak.',
                ]);
            }

            $hasSheet = $zip->locateName('xl/workbook.xml') !== false
                && $zip->locateName('xl/worksheets/sheet1.xml') !== false;
            $zip->close();

            if (! $hasSheet) {
                throw ValidationException::withMessages([
                    'file' => 'Struktur berkas XLSX tidak memiliki worksheet yang dikenali.',
                ]);
            }
        }

        return $extension;
    }

    /**
     * @return Generator<int, list<string>>
     */
    public function readRows(string $path, string $extension): Generator
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw ValidationException::withMessages(['file' => 'Berkas impor tidak dapat dibaca.']);
        }

        if ($extension === 'xlsx') {
            yield from $this->readXlsxRows($path);

            return;
        }

        yield from $this->readCsvRows($path);
    }

    /**
     * @return Generator<int, list<string>>
     */
    private function readCsvRows(string $path): Generator
    {
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw ValidationException::withMessages(['file' => 'Berkas CSV tidak dapat dibaca.']);
        }

        try {
            $first = true;

            while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                if ($row === [null]) {
                    yield [];

                    continue;
                }

                $cells = array_map(static fn ($value): string => trim((string) $value), $row);

                if ($first && isset($cells[0])) {
                    $cells[0] = preg_replace('/^\xEF\xBB\xBF/', '', $cells[0]) ?? $cells[0];
                }

                $first = false;

                yield $cells;
            }
        } finally {
            fclose($handle);
        }
    }

    /**
     * @return Generator<int, list<string>>
     */
    private function readXlsxRows(string $path): Generator
    {
        $zip = new ZipArchive();

        if ($zip->open($path) !== true) {
            throw ValidationException::withMessages(['file' => 'Struktur berkas XLSX tidak valid atau rusak.']);
        }

        $sheetEntry = $this->resolveFirstSheetPath($zip, $path);
        $sharedStrings = $this->readSharedStrings($zip);
        $sheetTemp = $this->extractEntryToTemp($zip, $sheetEntry);

        if ($sheetTemp === null) {
            $zip->close();
            throw ValidationException::withMessages(['file' => 'Worksheet XLSX tidak dapat dibaca.']);
        }

        $zip->close();

        $reader = new XMLReader();

        if (! $reader->open($sheetTemp, null, LIBXML_NONET | LIBXML_COMPACT)) {
            @unlink($sheetTemp);
            throw ValidationException::withMessages(['file' => 'Worksheet XLSX tidak dapat diparse.']);
        }

        try {
            $currentRow = null;
            $currentCell = null;
            $currentValue = '';
            $cellType = null;
            $capture = null;
            $nextColumn = 0;

            while ($reader->read()) {
                if ($reader->nodeType === XMLReader::ELEMENT) {
                    if ($reader->localName === 'row') {
                        $currentRow = [];
                        $nextColumn = 0;

                        continue;
                    }

                    if ($currentRow !== null && $reader->localName === 'c') {
                        $reference = (string) $reader->getAttribute('r');
                        $column = $this->columnIndex($reference);

                        if ($column === null) {
                            $column = $nextColumn;
                        }

                        $nextColumn = $column + 1;
                        $currentCell = $column;
                        $currentValue = '';
                        $cellType = $reader->getAttribute('t');
                        $capture = null;

                        continue;
                    }

                    if ($currentCell !== null && in_array($reader->localName, ['v', 't'], true)) {
                        $capture = $reader->localName;
                    }

                    continue;
                }

                if ($currentCell !== null && ($reader->nodeType === XMLReader::TEXT || $reader->nodeType === XMLReader::SIGNIFICANT_WHITESPACE || $reader->nodeType === XMLReader::CDATA)) {
                    if ($capture !== null) {
                        $currentValue .= $reader->value;
                    }

                    continue;
                }

                if ($reader->nodeType === XMLReader::END_ELEMENT) {
                    if ($reader->localName === 'c' && $currentCell !== null && $currentRow !== null) {
                        $currentRow[$currentCell] = $this->resolveCellValue($currentValue, $cellType, $sharedStrings);
                        $currentCell = null;
                        $currentValue = '';
                        $capture = null;
                        $cellType = null;

                        continue;
                    }

                    if (in_array($reader->localName, ['v', 't'], true)) {
                        $capture = null;

                        continue;
                    }

                    if ($reader->localName === 'row' && $currentRow !== null) {
                        if ($currentRow !== []) {
                            $max = max(array_keys($currentRow));
                            $cells = [];

                            for ($i = 0; $i <= $max; $i++) {
                                $cells[] = $currentRow[$i] ?? '';
                            }

                            yield $cells;
                        }

                        $currentRow = null;
                    }
                }
            }
        } finally {
            $reader->close();
            @unlink($sheetTemp);
        }
    }

    private function resolveCellValue(string $raw, ?string $type, array $sharedStrings): string
    {
        if ($type === 's') {
            $index = (int) $raw;

            return $sharedStrings[$index] ?? '';
        }

        if ($type === 'inlineStr') {
            return trim($raw);
        }

        return trim($raw);
    }

    private function resolveFirstSheetPath(ZipArchive $zip, string $path): string
    {
        $default = 'xl/worksheets/sheet1.xml';
        $workbook = $zip->getFromName('xl/workbook.xml');
        $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if ($workbook === false || $rels === false) {
            return $default;
        }

        $workbookXml = @simplexml_load_string($workbook);
        $relsXml = @simplexml_load_string($rels);

        if ($workbookXml === false || $relsXml === false) {
            return $default;
        }

        $sheetNodes = $workbookXml->xpath('//*[local-name()="sheet"]');

        if (! $sheetNodes) {
            return $default;
        }

        $attributes = $sheetNodes[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
        $relationshipId = (string) ($attributes['id'] ?? '');

        if ($relationshipId === '') {
            return $default;
        }

        $relationshipNodes = $relsXml->xpath('//*[local-name()="Relationship"]');

        foreach ($relationshipNodes ?: [] as $node) {
            if ((string) $node['Id'] === $relationshipId) {
                $target = ltrim((string) $node['Target'], '/');

                return str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
            }
        }

        return $default;
    }

    /**
     * @return list<string>
     */
    private function readSharedStrings(ZipArchive $zip): array
    {
        $temp = $this->extractEntryToTemp($zip, 'xl/sharedStrings.xml');

        if ($temp === null) {
            return [];
        }

        $reader = new XMLReader();
        $strings = [];

        if (! $reader->open($temp, null, LIBXML_NONET | LIBXML_COMPACT)) {
            @unlink($temp);

            return [];
        }

        try {
            $current = null;

            while ($reader->read()) {
                if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'si') {
                    $current = '';

                    continue;
                }

                if ($current !== null) {
                    if (($reader->nodeType === XMLReader::TEXT || $reader->nodeType === XMLReader::SIGNIFICANT_WHITESPACE || $reader->nodeType === XMLReader::CDATA) && $reader->depth > 0) {
                        $current .= $reader->value;
                    }

                    if ($reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 'si') {
                        $strings[] = trim($current);
                        $current = null;
                    }
                }
            }
        } finally {
            $reader->close();
            @unlink($temp);
        }

        return $strings;
    }

    private function extractEntryToTemp(ZipArchive $zip, string $entry): ?string
    {
        $stream = $zip->getStream($entry);

        if ($stream === false) {
            return null;
        }

        $temp = tempnam(sys_get_temp_dir(), 'xlsx_import_');

        if ($temp === false) {
            fclose($stream);

            return null;
        }

        $out = fopen($temp, 'wb');

        if ($out === false) {
            fclose($stream);
            @unlink($temp);

            return null;
        }

        stream_copy_to_stream($stream, $out);
        fclose($stream);
        fclose($out);

        return $temp;
    }

    private function columnIndex(string $reference): ?int
    {
        if (! preg_match('/^([A-Z]+)\d+/i', $reference, $matches)) {
            return null;
        }

        $letters = strtoupper($matches[1]);
        $index = 0;

        for ($i = 0, $length = strlen($letters); $i < $length; $i++) {
            $index = ($index * 26) + (ord($letters[$i]) - 64);
        }

        return $index - 1;
    }
}
