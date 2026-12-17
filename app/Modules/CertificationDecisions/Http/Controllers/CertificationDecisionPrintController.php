<?php

namespace App\Modules\CertificationDecisions\Http\Controllers;

use App\Models\User;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\CertificationDecisions\Services\CertificationDecisionService;
use App\Modules\CertificationDecisions\Services\DecisionEligibilityService;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Pratinjau dan ekspor PDF keputusan sertifikasi.
 *
 * Template resmi LSP/BNSP belum tersedia sehingga dokumen selalu berlabel
 * "DRAFT INTERNAL" sesuai konfigurasi, tidak memuat tanda tangan palsu, dan
 * tidak mengklaim sebagai formulir resmi BNSP.
 */
class CertificationDecisionPrintController extends Controller
{
    public function __construct(
        private readonly CertificationDecisionService $decisions,
        private readonly DecisionEligibilityService $eligibility,
    ) {}

    public function show(Request $request, CertificationDecision $decision): View
    {
        Gate::authorize('print', $decision);

        return view('certification-decisions.print', [
            'decision' => $this->loadDecision($decision),
            'printedAt' => now(),
            'mode' => 'preview',
            'label' => (string) config('sim_serti.certification_decision_pdf_label', 'DRAFT INTERNAL'),
            'templateVersion' => (string) config('sim_serti.certification_decision_pdf_template_version', '1.0'),
        ]);
    }

    public function pdf(Request $request, CertificationDecision $decision): Response
    {
        Gate::authorize('print', $decision);

        $loaded = $this->loadDecision($decision);
        $printedAt = now();
        $label = (string) config('sim_serti.certification_decision_pdf_label', 'DRAFT INTERNAL');
        $templateVersion = (string) config('sim_serti.certification_decision_pdf_template_version', '1.0');

        $html = view('certification-decisions.print', [
            'decision' => $loaded,
            'printedAt' => $printedAt,
            'mode' => 'pdf',
            'label' => $label,
            'templateVersion' => $templateVersion,
        ])->render();

        $hash = hash('sha256', $html.'|'.$loaded->decision_number.'|'.$loaded->version_number);

        /** @var User $actor */
        $actor = $request->user();
        $this->decisions->recordDocumentGeneration($loaded, $hash, $actor, $request);

        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $filename = 'keputusan-sertifikasi-'.preg_replace('/[^A-Za-z0-9\-]/', '_', (string) $loaded->decision_number).'.pdf';

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function loadDecision(CertificationDecision $decision): CertificationDecision
    {
        return $decision->load([
            'registration.applicant',
            'registration.mitra',
            'registration.tuk',
            'scheme',
            'schemeVersion',
            'mitra',
            'tuk',
            'applicant',
            'assessmentResult',
            'decider',
            'assignedDecider',
            'approver',
            'supersedes',
            'supersededBy',
        ]);
    }
}
