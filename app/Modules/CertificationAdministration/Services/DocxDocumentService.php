<?php

namespace App\Modules\CertificationAdministration\Services;

use App\Modules\CertificationAdministration\Support\DocumentStatus;
use Carbon\CarbonInterface;
use RuntimeException;
use ZipArchive;

/**
 * Penyusun dokumen DOCX internal (Office Open XML) tanpa pustaka eksternal.
 *
 * Memakai data terstruktur yang sama dengan cetak HTML/PDF: label internal,
 * kop/template, blok konten, penandatangan, footer, dan nomor halaman Word.
 * Tanda tangan tidak dipalsukan dan dokumen bukan format resmi BNSP.
 */
final class DocxDocumentService
{
    public function build(array $data): string
    {
        /** @var CarbonInterface|null $generatedAt */
        $generatedAt = $data['generatedAt'] ?? now('Asia/Jakarta');
        $generatedAtText = $generatedAt?->format('d-m-Y H:i') ?? now('Asia/Jakarta')->format('d-m-Y H:i');
        $title = trim((string) ($data['title'] ?? 'Dokumen Administrasi Asesmen'));
        $internalLabel = (string) ($data['internalLabel'] ?? 'DOKUMEN INTERNAL LSP KOMSINDO');
        $orientation = ($data['orientation'] ?? 'portrait') === 'landscape' ? 'landscape' : 'portrait';
        $isDraft = (bool) ($data['isDraft'] ?? true);
        $template = $data['template'] ?? null;
        $document = $data['document'] ?? null;
        $logo = $this->extractLogo($data['logoDataUri'] ?? null);

        $files = [
            '[Content_Types].xml' => $this->contentTypes($logo !== null),
            '_rels/.rels' => $this->rootRelationships(),
            'docProps/core.xml' => $this->coreProperties($title),
            'docProps/app.xml' => $this->appProperties(),
            'word/styles.xml' => $this->styles(),
            'word/footer1.xml' => $this->footer($internalLabel),
            'word/document.xml' => $this->document($data, $title, $internalLabel, $orientation, $isDraft, $template, $document, $logo, $generatedAtText),
            'word/_rels/document.xml.rels' => $this->documentRelationships($logo),
        ];

        if ($logo !== null) {
            $files['word/media/'.$logo['filename']] = $logo['binary'];
        }

        return $this->zip($files);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array{binary: string, filename: string, width: int, height: int}|null  $logo
     */
    private function document(
        array $data,
        string $title,
        string $internalLabel,
        string $orientation,
        bool $isDraft,
        mixed $template,
        mixed $document,
        ?array $logo,
        string $generatedAtText,
    ): string {
        $landscape = $orientation === 'landscape';
        $totalWidth = $landscape ? 15478 : 10546;
        $body = '';

        $body .= $this->paragraph($internalLabel.' - Bukan dokumen resmi BNSP', [
            'bold' => true,
            'size' => 17,
            'color' => '111827',
            'align' => 'center',
            'after' => 120,
            'border_bottom' => true,
        ]);

        if ($logo !== null) {
            $body .= $this->imageParagraph($logo);
        }

        $organizationName = (string) ($data['organizationName'] ?? 'LSP Komsindo');
        $organizationAddress = (string) ($data['organizationAddress'] ?? 'Alamat LSP belum diatur.');
        $organizationContact = (string) ($data['organizationContact'] ?? 'Kontak LSP belum diatur.');
        $organizationLicense = $data['organizationLicense'] ?? null;

        $body .= $this->paragraph($organizationName, [
            'bold' => true,
            'size' => 26,
            'align' => 'center',
            'after' => 40,
        ]);
        $body .= $this->paragraph($organizationAddress, [
            'size' => 18,
            'color' => '374151',
            'align' => 'center',
            'after' => 20,
        ]);
        $contactLine = $organizationContact.($organizationLicense ? ' - No. Lisensi: '.$organizationLicense : '');
        $body .= $this->paragraph($contactLine, [
            'size' => 18,
            'color' => '374151',
            'align' => 'center',
            'after' => 60,
        ]);

        if ($template !== null && trim((string) ($template->kop_text ?? '')) !== '') {
            $body .= $this->paragraph((string) $template->kop_text, [
                'size' => 18,
                'color' => '374151',
                'align' => 'center',
                'after' => 30,
            ]);
        }
        if ($template !== null && trim((string) ($template->header_html ?? '')) !== '') {
            $body .= $this->paragraph((string) $template->header_html, [
                'size' => 18,
                'color' => '374151',
                'align' => 'center',
                'after' => 60,
            ]);
        }

        $body .= $this->paragraph($title, [
            'bold' => true,
            'size' => 30,
            'align' => 'center',
            'before' => 80,
            'after' => 40,
            'border_bottom' => true,
        ]);

        $subtitle = trim((string) ($data['subtitle'] ?? ''));
        if ($subtitle !== '') {
            $body .= $this->paragraph($subtitle, [
                'size' => 19,
                'color' => '374151',
                'align' => 'center',
                'after' => 90,
            ]);
        }

        $statusEnum = $document ? DocumentStatus::tryFrom((string) $document->status) : null;
        $documentNumber = $document?->document_number;
        $documentVersion = $document?->version;
        if ($isDraft) {
            $badges = [($data['draftLabel'] ?? 'DRAFT').' - Belum Final'];
            if ($document) {
                $badges[] = $statusEnum?->label() ?? ucfirst((string) $document->status);
            }
            $badges[] = 'Nomor: '.($documentNumber ?: 'Belum bernomor');
            $badges[] = 'Versi: '.($documentVersion ?? 'Draf');
        } else {
            $badges = ['FINAL'];
            $badges[] = 'Nomor: '.($documentNumber ?: '-');
            $badges[] = 'Versi: '.($documentVersion ?? '-');
            if ($statusEnum) {
                $badges[] = $statusEnum->label();
            }
        }
        if (! empty($data['preview'])) {
            $badges[] = 'Pratinjau';
        }
        $badges[] = $template !== null
            ? 'Template: '.($template->code ?? '-').' v'.($template->version ?? '-')
            : 'Template bawaan internal';

        $body .= $this->paragraph(implode('  |  ', $badges), [
            'bold' => true,
            'size' => 17,
            'color' => $isDraft ? 'B91C1C' : '15803D',
            'align' => 'center',
            'after' => 80,
        ]);

        if ($isDraft) {
            $draftNote = $document
                ? 'Dokumen ini berstatus '.strtoupper($statusEnum?->label() ?? 'DRAF').' dan belum final. Nomor dokumen baru dibuat saat finalisasi/pencetakan resmi. Jangan diperlakukan sebagai dokumen final.'
                : 'Halaman ini adalah pratinjau template. Dokumen final akan memuat nomor dokumen, versi, dan status setelah data nyata dicetak.';
            $body .= $this->paragraph($draftNote, [
                'size' => 17,
                'color' => '991B1B',
                'after' => 80,
            ]);
        }

        $meta = 'Dicetak dari SIM-SERTI KOMSINDO pada '.$generatedAtText.' WIB';
        if ($document?->first_printed_at) {
            $meta .= ' - Pertama dicetak '.$document->first_printed_at->timezone('Asia/Jakarta')->format('d-m-Y H:i').' WIB - Jumlah cetak '.$document->print_count;
        }
        $meta .= '.';
        $body .= $this->paragraph($meta, [
            'size' => 16,
            'color' => '6B7280',
            'after' => 100,
        ]);

        foreach ((array) ($data['blocks'] ?? []) as $block) {
            if (! is_array($block)) {
                continue;
            }
            $body .= $this->block($block, $totalWidth);
        }

        $signers = array_values((array) ($data['signers'] ?? []));
        if ($signers !== []) {
            $body .= $this->signatureTable($signers, $totalWidth);
        }

        $footerText = trim((string) ($data['footerText'] ?? ''));
        if ($footerText !== '') {
            $body .= $this->paragraph($footerText, [
                'size' => 17,
                'color' => '374151',
                'before' => 80,
                'after' => 40,
                'border_top' => true,
            ]);
        }
        $body .= $this->paragraph($internalLabel.' - Dokumen internal LSP Komsindo, bukan dokumen resmi BNSP. Tanda tangan tidak dipalsukan dan diisi sesuai mekanisme resmi LSP.', [
            'size' => 16,
            'color' => '374151',
            'after' => 30,
        ]);
        if ($document?->content_hash) {
            $body .= $this->paragraph('Hash konten: '.$document->content_hash, [
                'size' => 14,
                'color' => '374151',
                'after' => 20,
            ]);
        }
        $paperSize = $template?->paper_size ?: 'A4';
        $body .= $this->paragraph('Dihasilkan '.$generatedAtText.' WIB - Ukuran '.$paperSize.' '.($landscape ? 'lanskap' : 'potret').'.', [
            'size' => 16,
            'color' => '6B7280',
            'after' => 40,
        ]);

        $pageWidth = $landscape ? 16838 : 11906;
        $pageHeight = $landscape ? 11906 : 16838;
        $sectPr = '<w:sectPr>'
            .'<w:footerReference w:type="default" r:id="rId1"/>'
            .'<w:pgSz w:w="'.$pageWidth.'" w:h="'.$pageHeight.'"'.($landscape ? ' w:orient="landscape"' : '').'/>'
            .'<w:pgMar w:top="794" w:right="680" w:bottom="1021" w:left="680" w:header="708" w:footer="567" w:gutter="0"/>'
            .'</w:sectPr>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"'
            .' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"'
            .' xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing"'
            .' xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"'
            .' xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            .'<w:body>'.$body.$sectPr.'</w:body></w:document>';
    }

    /** @param array<string, mixed> $block */
    private function block(array $block, int $totalWidth): string
    {
        $type = (string) ($block['type'] ?? 'text');
        $title = trim((string) ($block['title'] ?? ''));
        $xml = '';

        if ($title !== '') {
            $xml .= $this->paragraph($title, [
                'bold' => true,
                'size' => 19,
                'before' => 100,
                'after' => 40,
                'border_bottom' => true,
            ]);
        }

        if ($type === 'kv') {
            $rows = [];
            foreach ((array) ($block['rows'] ?? []) as $label => $value) {
                $rows[] = [(string) $label, (string) ($value ?? '-')];
            }
            if ($rows === []) {
                return $xml.$this->paragraph('Belum ada data.', ['italic' => true, 'color' => '6B7280', 'size' => 18]);
            }

            return $xml.$this->kvTable($rows, $totalWidth);
        }

        if ($type === 'table') {
            $headers = array_values(array_map('strval', (array) ($block['headers'] ?? [])));
            $rows = [];
            foreach ((array) ($block['rows'] ?? []) as $row) {
                $cells = [];
                foreach ((array) $row as $cell) {
                    $cells[] = (string) ($cell ?? '-');
                }
                $rows[] = $cells;
            }
            if ($rows === []) {
                return $xml.$this->paragraph('Belum ada data.', ['italic' => true, 'color' => '6B7280', 'size' => 18]);
            }

            return $xml.$this->dataTable($headers, $rows, $totalWidth);
        }

        $text = (string) ($block['text'] ?? '');
        if (trim($text) === '') {
            return $xml.$this->paragraph('Belum ada data.', ['italic' => true, 'color' => '6B7280', 'size' => 18]);
        }

        return $xml.$this->paragraph($text, ['size' => 19, 'after' => 70]);
    }

    /** @param list<array{0: string, 1: string}> $rows */
    private function kvTable(array $rows, int $totalWidth): string
    {
        $labelWidth = (int) round($totalWidth * 0.28);
        $valueWidth = $totalWidth - $labelWidth;
        $xml = '<w:tbl><w:tblPr><w:tblW w:w="'.$totalWidth.'" w:type="dxa"/><w:tblLayout w:type="fixed"/>'
            .$this->tableBorders()
            .'<w:tblCellMar><w:top w:w="40" w:type="dxa"/><w:left w:w="80" w:type="dxa"/><w:bottom w:w="40" w:type="dxa"/><w:right w:w="80" w:type="dxa"/></w:tblCellMar>'
            .'</w:tblPr><w:tblGrid><w:gridCol w:w="'.$labelWidth.'"/><w:gridCol w:w="'.$valueWidth.'"/></w:tblGrid>';

        foreach ($rows as [$label, $value]) {
            $xml .= '<w:tr>'
                .$this->cell($label, $labelWidth, ['bold' => true, 'shading' => 'F3F4F6', 'size' => 18])
                .$this->cell($value, $valueWidth, ['size' => 18])
                .'</w:tr>';
        }

        return $xml.'</w:tbl>';
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     */
    private function dataTable(array $headers, array $rows, int $totalWidth): string
    {
        $columnCount = max(1, max(count($headers), ...array_map('count', $rows)));
        $width = (int) floor($totalWidth / $columnCount);
        $xml = '<w:tbl><w:tblPr><w:tblW w:w="'.$totalWidth.'" w:type="dxa"/><w:tblLayout w:type="fixed"/>'
            .$this->tableBorders()
            .'<w:tblCellMar><w:top w:w="40" w:type="dxa"/><w:left w:w="70" w:type="dxa"/><w:bottom w:w="40" w:type="dxa"/><w:right w:w="70" w:type="dxa"/></w:tblCellMar>'
            .'</w:tblPr><w:tblGrid>';
        for ($i = 0; $i < $columnCount; $i++) {
            $xml .= '<w:gridCol w:w="'.$width.'"/>';
        }
        $xml .= '</w:tblGrid>';

        if ($headers !== []) {
            $xml .= '<w:tr><w:trPr><w:tblHeader/></w:trPr>';
            for ($i = 0; $i < $columnCount; $i++) {
                $xml .= $this->cell($headers[$i] ?? '', $width, ['bold' => true, 'shading' => 'E5E7EB', 'size' => 17]);
            }
            $xml .= '</w:tr>';
        }

        foreach ($rows as $row) {
            $xml .= '<w:tr>';
            for ($i = 0; $i < $columnCount; $i++) {
                $xml .= $this->cell($row[$i] ?? '', $width, ['size' => 17]);
            }
            $xml .= '</w:tr>';
        }

        return $xml.'</w:tbl>';
    }

    /** @param list<array<string, mixed>> $signers */
    private function signatureTable(array $signers, int $totalWidth): string
    {
        $chunks = array_chunk($signers, 2);
        $xml = '<w:tbl><w:tblPr><w:tblW w:w="'.$totalWidth.'" w:type="dxa"/><w:tblLayout w:type="fixed"/>'
            .'<w:tblBorders><w:top w:val="nil"/><w:left w:val="nil"/><w:bottom w:val="nil"/><w:right w:val="nil"/><w:insideH w:val="nil"/><w:insideV w:val="nil"/></w:tblBorders>'
            .'</w:tblPr><w:tblGrid><w:gridCol w:w="'.(int) floor($totalWidth / 2).'"/><w:gridCol w:w="'.(int) ceil($totalWidth / 2).'"/></w:tblGrid>';

        foreach ($chunks as $chunk) {
            $xml .= '<w:tr>';
            for ($i = 0; $i < 2; $i++) {
                $signer = $chunk[$i] ?? null;
                $width = $i === 0 ? (int) floor($totalWidth / 2) : (int) ceil($totalWidth / 2);
                if (! is_array($signer)) {
                    $xml .= '<w:tc><w:tcPr><w:tcW w:w="'.$width.'" w:type="dxa"/></w:tcPr>'.$this->paragraph('', ['size' => 18]).'</w:tc>';

                    continue;
                }
                $cell = $this->paragraph((string) ($signer['label'] ?? 'Penandatangan'), ['bold' => true, 'size' => 18, 'align' => 'center', 'after' => 80]);
                $cell .= $this->paragraph('', ['size' => 20, 'after' => 120]);
                $cell .= $this->paragraph('', ['size' => 20, 'after' => 120]);
                $cell .= $this->paragraph((string) ($signer['name'] ?? '................................'), ['bold' => true, 'size' => 18, 'align' => 'center', 'underline' => true, 'after' => 20]);
                $title = trim((string) ($signer['title'] ?? ''));
                if ($title !== '') {
                    $cell .= $this->paragraph($title, ['size' => 17, 'color' => '374151', 'align' => 'center', 'after' => 20]);
                }
                $xml .= '<w:tc><w:tcPr><w:tcW w:w="'.$width.'" w:type="dxa"/></w:tcPr>'.$cell.'</w:tc>';
            }
            $xml .= '</w:tr>';
        }

        return $xml.'</w:tbl>';
    }

    /** @param array<string, mixed> $options */
    private function cell(string $value, int $width, array $options = []): string
    {
        $shading = ! empty($options['shading'])
            ? '<w:shd w:val="clear" w:color="auto" w:fill="'.$options['shading'].'"/>'
            : '';

        return '<w:tc><w:tcPr><w:tcW w:w="'.$width.'" w:type="dxa"/>'.$shading.'<w:vAlign w:val="top"/></w:tcPr>'
            .$this->paragraph($value === '' ? '-' : $value, [
                'bold' => ! empty($options['bold']),
                'size' => $options['size'] ?? 18,
                'after' => 20,
            ])
            .'</w:tc>';
    }

    /** @param array<string, mixed> $options */
    private function paragraph(string $text, array $options = []): string
    {
        $size = (int) ($options['size'] ?? 21);
        $color = (string) ($options['color'] ?? '111827');
        $align = $options['align'] ?? null;
        $after = (int) ($options['after'] ?? 80);
        $before = (int) ($options['before'] ?? 0);
        $lines = preg_split('/\R/u', $text) ?: [''];

        $pPr = '<w:pPr><w:spacing w:before="'.$before.'" w:after="'.$after.'" w:line="260" w:lineRule="auto"/>';
        if (is_string($align) && $align !== '') {
            $pPr .= '<w:jc w:val="'.htmlspecialchars($align, ENT_XML1).'"/>';
        }
        $borders = '';
        if (! empty($options['border_top'])) {
            $borders .= '<w:top w:val="single" w:sz="4" w:space="2" w:color="9CA3AF"/>';
        }
        if (! empty($options['border_bottom'])) {
            $borders .= '<w:bottom w:val="single" w:sz="6" w:space="1" w:color="6B7280"/>';
        }
        if ($borders !== '') {
            $pPr .= '<w:pBdr>'.$borders.'</w:pBdr>';
        }
        if (! empty($options['shading'])) {
            $pPr .= '<w:shd w:val="clear" w:color="auto" w:fill="'.htmlspecialchars((string) $options['shading'], ENT_XML1).'"/>';
        }
        $pPr .= '</w:pPr>';

        $rPr = '<w:rPr><w:rFonts w:ascii="DejaVu Sans" w:hAnsi="DejaVu Sans" w:cs="DejaVu Sans"/>';
        if (! empty($options['bold'])) {
            $rPr .= '<w:b/><w:bCs/>';
        }
        if (! empty($options['italic'])) {
            $rPr .= '<w:i/><w:iCs/>';
        }
        if (! empty($options['underline'])) {
            $rPr .= '<w:u w:val="single"/>';
        }
        $rPr .= '<w:color w:val="'.htmlspecialchars($color, ENT_XML1).'"/><w:sz w:val="'.$size.'"/><w:szCs w:val="'.$size.'"/></w:rPr>';

        $xml = '';
        foreach ($lines as $line) {
            $xml .= '<w:p>'.$pPr.'<w:r>'.$rPr.'<w:t xml:space="preserve">'.$this->x($line).'</w:t></w:r></w:p>';
        }

        return $xml;
    }

    /** @param array{binary: string, filename: string, width: int, height: int} $logo */
    private function imageParagraph(array $logo): string
    {
        $max = 600000;
        $ratio = min($max / max(1, $logo['width']), $max / max(1, $logo['height']));
        $cx = (int) round($logo['width'] * $ratio);
        $cy = (int) round($logo['height'] * $ratio);

        return '<w:p><w:pPr><w:jc w:val="center"/><w:spacing w:after="80"/></w:pPr><w:r><w:drawing>'
            .'<wp:inline distT="0" distB="0" distL="0" distR="0">'
            .'<wp:extent cx="'.$cx.'" cy="'.$cy.'"/>'
            .'<wp:effectExtent l="0" t="0" r="0" b="0"/>'
            .'<wp:docPr id="1" name="Logo LSP"/>'
            .'<a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            .'<pic:pic><pic:nvPicPr><pic:cNvPr id="0" name="'.$this->x($logo['filename']).'"/><pic:cNvPicPr/></pic:nvPicPr>'
            .'<pic:blipFill><a:blip r:embed="rId3"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>'
            .'<pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="'.$cx.'" cy="'.$cy.'"/></a:xfrm>'
            .'<a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr></pic:pic>'
            .'</a:graphicData></a:graphic>'
            .'</wp:inline></w:drawing></w:r></w:p>';
    }

    private function tableBorders(): string
    {
        return '<w:tblBorders>'
            .'<w:top w:val="single" w:sz="4" w:space="0" w:color="6B7280"/>'
            .'<w:left w:val="single" w:sz="4" w:space="0" w:color="6B7280"/>'
            .'<w:bottom w:val="single" w:sz="4" w:space="0" w:color="6B7280"/>'
            .'<w:right w:val="single" w:sz="4" w:space="0" w:color="6B7280"/>'
            .'<w:insideH w:val="single" w:sz="4" w:space="0" w:color="6B7280"/>'
            .'<w:insideV w:val="single" w:sz="4" w:space="0" w:color="6B7280"/>'
            .'</w:tblBorders>';
    }

    /**
     * @param  array{binary: string, filename: string, width: int, height: int}|null  $logo
     */
    private function contentTypes(bool $hasLogo): string
    {
        $imageDefaults = $hasLogo
            ? '<Default Extension="png" ContentType="image/png"/><Default Extension="jpg" ContentType="image/jpeg"/><Default Extension="jpeg" ContentType="image/jpeg"/>'
            : '';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .$imageDefaults
            .'<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            .'<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
            .'<Override PartName="/word/footer1.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.footer+xml"/>'
            .'<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
            .'<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>'
            .'</Types>';
    }

    private function rootRelationships(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
            .'<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>'
            .'</Relationships>';
    }

    /** @param array{binary: string, filename: string, width: int, height: int}|null $logo */
    private function documentRelationships(?array $logo): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/footer" Target="footer1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        if ($logo !== null) {
            $xml .= '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/'.$this->x($logo['filename']).'"/>';
        }

        return $xml.'</Relationships>';
    }

    private function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:docDefaults><w:rPrDefault><w:rPr><w:rFonts w:ascii="DejaVu Sans" w:hAnsi="DejaVu Sans" w:cs="DejaVu Sans"/><w:sz w:val="21"/><w:szCs w:val="21"/></w:rPr></w:rPrDefault>'
            .'<w:pPrDefault><w:pPr><w:spacing w:after="80" w:line="260" w:lineRule="auto"/></w:pPr></w:pPrDefault></w:docDefaults>'
            .'<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/></w:style>'
            .'</w:styles>';
    }

    private function footer(string $internalLabel): string
    {
        $runProps = '<w:rPr><w:rFonts w:ascii="DejaVu Sans" w:hAnsi="DejaVu Sans" w:cs="DejaVu Sans"/><w:color w:val="374151"/><w:sz w:val="16"/><w:szCs w:val="16"/></w:rPr>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:ftr xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:p><w:pPr><w:jc w:val="center"/><w:spacing w:after="0"/></w:pPr>'
            .'<w:r>'.$runProps.'<w:t xml:space="preserve">'.$this->x($internalLabel).' - Halaman </w:t></w:r>'
            .$this->fieldRun('PAGE', '1', $runProps)
            .'<w:r>'.$runProps.'<w:t xml:space="preserve"> dari </w:t></w:r>'
            .$this->fieldRun('NUMPAGES', '1', $runProps)
            .'</w:p></w:ftr>';
    }

    private function fieldRun(string $instruction, string $placeholder, string $runProps): string
    {
        return '<w:r>'.$runProps.'<w:fldChar w:fldCharType="begin"/></w:r>'
            .'<w:r>'.$runProps.'<w:instrText xml:space="preserve"> '.$instruction.' </w:instrText></w:r>'
            .'<w:r>'.$runProps.'<w:fldChar w:fldCharType="separate"/></w:r>'
            .'<w:r>'.$runProps.'<w:t>'.$this->x($placeholder).'</w:t></w:r>'
            .'<w:r>'.$runProps.'<w:fldChar w:fldCharType="end"/></w:r>';
    }

    private function coreProperties(string $title): string
    {
        $now = gmdate('Y-m-d\TH:i:s\Z');

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties"'
            .' xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/"'
            .' xmlns:dcmitype="http://purl.org/dc/dcmitype/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
            .'<dc:title>'.$this->x($title).'</dc:title>'
            .'<dc:creator>SIM-SERTI KOMSINDO</dc:creator>'
            .'<cp:lastModifiedBy>SIM-SERTI KOMSINDO</cp:lastModifiedBy>'
            .'<dcterms:created xsi:type="dcterms:W3CDTF">'.$now.'</dcterms:created>'
            .'<dcterms:modified xsi:type="dcterms:W3CDTF">'.$now.'</dcterms:modified>'
            .'</cp:coreProperties>';
    }

    private function appProperties(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties">'
            .'<Application>SIM-SERTI KOMSINDO</Application>'
            .'</Properties>';
    }

    /**
     * @return array{binary: string, filename: string, width: int, height: int}|null
     */
    private function extractLogo(mixed $dataUri): ?array
    {
        if (! is_string($dataUri) || ! preg_match('~^data:image/(png|jpe?g);base64,(.+)$~s', $dataUri, $matches)) {
            return null;
        }
        $binary = base64_decode($matches[2], true);
        if ($binary === false || $binary === '') {
            return null;
        }
        $info = @getimagesizefromstring($binary);
        if (! is_array($info) || ($info[0] ?? 0) < 1 || ($info[1] ?? 0) < 1) {
            return null;
        }
        $extension = strtolower($matches[1]) === 'png' ? 'png' : 'jpeg';

        return [
            'binary' => $binary,
            'filename' => 'logo.'.$extension,
            'width' => (int) $info[0],
            'height' => (int) $info[1],
        ];
    }

    /** @param array<string, string> $files */
    private function zip(array $files): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'simdocx_');
        if ($tmp === false) {
            throw new RuntimeException('Tidak dapat membuat berkas sementara DOCX.');
        }

        try {
            $zip = new ZipArchive;
            if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Tidak dapat membuka arsip DOCX.');
            }
            foreach ($files as $name => $content) {
                $zip->addFromString($name, $content);
            }
            if (! $zip->close()) {
                throw new RuntimeException('Tidak dapat menulis arsip DOCX.');
            }
            $binary = (string) file_get_contents($tmp);
        } finally {
            if (is_file($tmp)) {
                @unlink($tmp);
            }
        }

        if ($binary === '') {
            throw new RuntimeException('Arsip DOCX kosong.');
        }

        return $binary;
    }

    private function x(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
