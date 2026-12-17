<?php

namespace App\Modules\AssessmentResults\Http\Controllers;

use App\Models\User;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Modules\AssessmentResults\Services\AssessmentResultService;
use App\Modules\AssessmentResults\Services\ResultCompletenessService;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Pratinjau dan ekspor PDF laporan hasil asesmen.
 *
 * Template resmi LSP/BNSP belum tersedia, sehingga dokumen selalu diberi label
 * "DRAFT INTERNAL" dan tidak mengklaim sebagai formulir resmi. Tanda tangan
 * tidak dipalsukan.
 */
class AssessmentResultPrintController extends Controller
{
    public function __construct(private readonly AssessmentResultService $results) {}

    public function show(Request $request, AssessmentResult $result): View
    {
        Gate::authorize('print', $result);

        $result = $this->loadResult($result);

        return view('assessment-results.print', [
            'result' => $result,
            'completeness' => $this->completeness($result),
            'printedAt' => now(),
            'mode' => 'preview',
        ]);
    }

    public function pdf(Request $request, AssessmentResult $result): Response
    {
        Gate::authorize('print', $result);

        $result = $this->loadResult($result);

        $html = view('assessment-results.print', [
            'result' => $result,
            'completeness' => $this->completeness($result),
            'printedAt' => now(),
            'mode' => 'pdf',
        ])->render();

        $hash = hash('sha256', $html.'|'.$result->result_number.'|'.$result->version_number);

        /** @var User $actor */
        $actor = $request->user();
        $this->results->recordDocumentGeneration($result, $hash, $actor, $request);

        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $filename = 'hasil-asesmen-'.preg_replace('/[^A-Za-z0-9\-]/', '_', (string) $result->result_number).'.pdf';

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function loadResult(AssessmentResult $result): AssessmentResult
    {
        return $result->load([
            'execution.registration.applicant',
            'execution.schedule.mitra',
            'execution.schedule.tuk',
            'execution.leadAssessor.user',
            'execution.evidences.unit',
            'execution.evidences.performanceCriterion',
            'registration.applicant',
            'registration.mitra',
            'registration.tuk',
            'scheme',
            'schemeVersion',
            'leadAssessor.user',
            'details.unit',
            'details.element',
            'details.performanceCriterion',
            'details.assessor',
            'details.evidences.evidence',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function completeness(AssessmentResult $result): array
    {
        return app(ResultCompletenessService::class)->evaluate($result);
    }
}
