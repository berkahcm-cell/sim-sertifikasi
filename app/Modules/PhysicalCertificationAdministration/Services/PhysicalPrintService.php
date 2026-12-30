<?php

namespace App\Modules\PhysicalCertificationAdministration\Services;

use App\Modules\ApplicationSettings\Services\ApplicationSettingsService;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentRecord;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentTemplate;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalReportPackage;
use App\Modules\PhysicalCertificationAdministration\Support\DocumentStatus;
use App\Modules\PhysicalCertificationAdministration\Support\DocumentType;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Layout cetak A4 (potret/lanskap) dengan kop LSP dari Application Settings,
 * label dokumen internal, area tanda tangan manual, dan nomor halaman PDF.
 */
final class PhysicalPrintService
{
    public function __construct(private readonly ApplicationSettingsService $settings) {}

    public function preview(PhysicalDocumentRecord $record): View
    {
        return view('physical-certification-administration.print.document', $this->prepare($record));
    }

    /**
     * @param  array<string, mixed>  $content
     * @param  array<int, array<string, mixed>>  $signatories
     */
    public function previewFromSnapshot(array $content, string $title, ?string $number, int $version, ?string $status, array $signatories = []): View
    {
        $type = DocumentType::tryFrom((string) ($content['document_type'] ?? ''));
        $data = $this->baseData($type?->orientation() ?? 'portrait');

        return view('physical-certification-administration.print.document', [
            ...$data,
            'title' => $title,
            'document' => null,
            'content' => $content,
            'documentNumber' => $number,
            'documentVersion' => $version,
            'documentStatus' => $status,
            'isDraft' => ! in_array($status, DocumentStatus::finalValues(), true),
            'signatories' => $signatories ?: $this->contentSigners($content),
            'type' => $type,
        ]);
    }

    public function pdf(PhysicalDocumentRecord $record, string $filename = 'dokumen-fisik.pdf'): Response
    {
        $data = $this->prepare($record);
        $html = view('physical-certification-administration.print.document', $data)->render();

        return $this->renderPdf($html, $data['orientation'], $filename);
    }

    public function packagePdf(PhysicalReportPackage $package, string $filename = 'paket-laporan-fisik.pdf'): Response
    {
        $items = [];
        foreach ($package->items as $item) {
            if (! $item->include || ! is_array($item->snapshot)) {
                continue;
            }
            $snapshot = $item->snapshot;
            $content = $snapshot['content'] ?? [];
            $type = DocumentType::tryFrom((string) $item->document_type);
            $items[] = [
                'title' => $item->title,
                'documentNumber' => $item->document_number,
                'documentVersion' => $item->version,
                'documentStatus' => $item->document_status,
                'content' => $content,
                'type' => $type,
                'orientation' => $type?->orientation() ?? 'portrait',
                'signatories' => $snapshot['signatories'] ?? $this->contentSigners($content),
                'isDraft' => false,
            ];
        }

        $data = [
            ...$this->baseData('portrait'),
            'package' => $package,
            'items' => $items,
            'isDraft' => ! $package->isFinal(),
        ];
        $html = view('physical-certification-administration.print.package', $data)->render();

        return $this->renderPdf($html, 'portrait', $filename);
    }

    public function packagePreview(PhysicalReportPackage $package): View
    {
        $items = [];
        foreach ($package->items as $item) {
            if (! $item->include || ! is_array($item->snapshot)) {
                continue;
            }
            $snapshot = $item->snapshot;
            $content = $snapshot['content'] ?? [];
            $type = DocumentType::tryFrom((string) $item->document_type);
            $items[] = [
                'title' => $item->title,
                'documentNumber' => $item->document_number,
                'documentVersion' => $item->version,
                'documentStatus' => $item->document_status,
                'content' => $content,
                'type' => $type,
                'orientation' => $type?->orientation() ?? 'portrait',
                'signatories' => $snapshot['signatories'] ?? $this->contentSigners($content),
                'isDraft' => false,
            ];
        }

        return view('physical-certification-administration.print.package', [
            ...$this->baseData('portrait'),
            'package' => $package,
            'items' => $items,
            'isDraft' => ! $package->isFinal(),
        ]);
    }

    /** @return array<string, mixed> */
    private function prepare(PhysicalDocumentRecord $record): array
    {
        $record->loadMissing(['signatories', 'template']);
        $type = DocumentType::tryFrom((string) $record->document_type);
        $content = $record->content ?? [];
        $template = $record->template;
        $orientation = $template?->kind === 'internal_lsp' && $type ? $type->orientation() : ($type?->orientation() ?? 'portrait');

        return [
            ...$this->baseData($orientation),
            'title' => $record->title,
            'document' => $record,
            'content' => $content,
            'documentNumber' => $record->document_number,
            'documentVersion' => $record->version,
            'documentStatus' => $record->status,
            'isDraft' => ! $record->isFinal(),
            'signatories' => $record->signatories->map->only(['role_label', 'position', 'name', 'organization', 'authorization_note', 'approved_at'])->all(),
            'type' => $type,
        ];
    }

    /** @return array<string, mixed> */
    private function baseData(string $orientation): array
    {
        $identity = $this->settings->identity();

        return [
            'orientation' => $orientation === 'landscape' ? 'landscape' : 'portrait',
            'internalLabel' => (string) config('sim_serti.physical_admin.internal_label', 'DOKUMEN INTERNAL LSP KOMSINDO'),
            'draftLabel' => (string) config('sim_serti.physical_admin.draft_label', 'DRAFT'),
            'organizationName' => $identity['lsp_name'] ?? 'LSP Komsindo',
            'organizationAddress' => $identity['lsp_address'] ?? '',
            'organizationContact' => $identity['lsp_contact'] ?? '',
            'logoUrl' => $identity['logo_url'] ?? null,
            'generatedAt' => now(config('sim_serti.physical_admin.timezone', 'Asia/Jakarta')),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function contentSigners(array $content): array
    {
        return [[
            'role_label' => 'Pihak LSP KOMSINDO',
            'position' => 'Pejabat Berwenang LSP',
            'name' => null,
            'organization' => $this->settings->identity()['lsp_name'] ?? 'LSP Komsindo',
            'authorization_note' => 'Area tanda tangan basah manual.',
        ]];
    }

    private function renderPdf(string $html, string $orientation, string $filename): Response
    {
        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('chroot', base_path());

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', $orientation === 'landscape' ? 'landscape' : 'portrait');
        $dompdf->render();

        $canvas = $dompdf->getCanvas();
        $width = $canvas->get_width();
        $height = $canvas->get_height();
        $canvas->page_text(max(36.0, $width - 170.0), $height - 24.0, 'Halaman {PAGE_NUM} dari {PAGE_COUNT}', 'DejaVu Sans', 8.0, [0.29, 0.33, 0.38]);

        $safeName = preg_replace('/[^A-Za-z0-9._-]+/', '-', preg_replace('/\.pdf$/i', '', trim($filename)) ?: 'dokumen-fisik') ?: 'dokumen-fisik';

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$safeName.'.pdf"',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
