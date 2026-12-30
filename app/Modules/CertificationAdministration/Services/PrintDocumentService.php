<?php

namespace App\Modules\CertificationAdministration\Services;

use App\Modules\ApplicationSettings\Services\ApplicationSettingsService;
use App\Modules\CertificationAdministration\Models\AssessmentAdminDocument;
use App\Modules\CertificationAdministration\Models\AssessmentAdminTemplate;
use App\Modules\CertificationAdministration\Support\TemplateType;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Penyaji dokumen internal: HTML pratinjau/cetak dan PDF privat via Dompdf.
 *
 * Seluruh dokumen memakai satu layout dengan label internal, header/kop dari
 * template aktif (bila ada), blok konten terstruktur, area tanda tangan, dan
 * footer. Tanda tangan tidak dipalsukan.
 */
final class PrintDocumentService
{
    public function __construct(
        private readonly TemplateService $templates,
        private readonly DocxDocumentService $docx,
        private readonly ApplicationSettingsService $appSettings,
    ) {}

    /** @param array<string, mixed> $data */
    public function view(array $data): View
    {
        return view('certification-administration.print.document', $this->prepare($data));
    }

    /** @param array<string, mixed> $data */
    public function pdf(array $data, string $filename = 'dokumen-internal.pdf'): Response
    {
        $prepared = $this->prepare($data);
        $html = view('certification-administration.print.document', $prepared)->render();

        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('chroot', base_path());

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $orientation = ($prepared['orientation'] ?? 'portrait') === 'landscape' ? 'landscape' : 'portrait';
        $dompdf->setPaper('A4', $orientation);
        $dompdf->render();

        // Nomor halaman dijamin digambar pada setiap halaman PDF oleh canvas Dompdf.
        $canvas = $dompdf->getCanvas();
        $width = $canvas->get_width();
        $height = $canvas->get_height();
        $canvas->page_text(
            max(36.0, $width - 150.0),
            $height - 26.0,
            'Halaman {PAGE_NUM} dari {PAGE_COUNT}',
            'DejaVu Sans',
            8.0,
            [0.29, 0.33, 0.38],
        );

        $safeName = $this->safeFilename($filename, 'pdf');

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$safeName.'"',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Dokumen DOCX internal untuk diunduh; format privat dan tercatat di registry.
     *
     * @param  array<string, mixed>  $data
     */
    public function docx(array $data, string $filename = 'dokumen-internal.docx'): Response
    {
        $prepared = $this->prepare($data);
        $binary = $this->docx->build($prepared);
        $safeName = $this->safeFilename($filename, 'docx');

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Content-Disposition' => 'attachment; filename="'.$safeName.'"',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function safeFilename(string $filename, string $extension): string
    {
        $name = preg_replace('/\.(pdf|docx)$/i', '', trim($filename)) ?: 'dokumen-internal';
        $safeName = preg_replace('/[^A-Za-z0-9._-]+/', '-', $name) ?: 'dokumen-internal';

        return $safeName.'.'.$extension;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function prepare(array $data): array
    {
        /** @var AssessmentAdminDocument|null $document */
        $document = $data['document'] ?? null;
        $templateType = $data['template_type'] ?? null;
        $template = $data['template'] ?? null;

        if (! $template instanceof AssessmentAdminTemplate) {
            $template = $this->templates->activeTemplate($templateType instanceof TemplateType ? $templateType : (is_string($templateType) ? TemplateType::tryFrom($templateType) : null));
        }

        $isDraft = $document ? ! $document->isFinal() : true;
        $identity = $this->appSettings->identity();
        $assessment = $this->appSettings->assessment();

        return [
            ...$data,
            'template' => $template,
            'logoDataUri' => $this->templates->logoDataUri($template),
            'signers' => $this->templates->signers($template, $data['signers'] ?? []),
            'isDraft' => $isDraft,
            'internalLabel' => $assessment['internal_label'] ?: config('sim_serti.assessment_admin.internal_label', 'DOKUMEN INTERNAL LSP KOMSINDO'),
            'draftLabel' => $assessment['draft_label'] ?: config('sim_serti.assessment_admin.draft_label', 'DRAFT'),
            'organizationName' => $template?->header_title ?: $identity['lsp_name'],
            'organizationAddress' => $template?->header_subtitle ?: $identity['lsp_address'],
            'organizationContact' => $identity['lsp_contact'],
            'organizationLicense' => $assessment['license_number'] ?: config('sim_serti.assessment_admin.organization_license_number'),
            'orientation' => $template?->orientation ?: ($data['orientation'] ?? 'portrait'),
            'paperSize' => $template?->paper_size ?: 'A4',
            'footerText' => $template?->footer_text ?: (($assessment['footer_text'] ?: null) ?? ($data['footer_text'] ?? null)),
            'generatedAt' => now('Asia/Jakarta'),
        ];
    }
}
