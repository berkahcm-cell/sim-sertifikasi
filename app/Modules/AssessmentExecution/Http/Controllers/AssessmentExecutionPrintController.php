<?php

namespace App\Modules\AssessmentExecution\Http\Controllers;

use App\Modules\Assessment\Models\Assessment;
use App\Modules\AssessmentExecution\Services\DocumentationCompletenessService;
use App\Modules\AssessmentExecution\Services\ExecutionHistoryRecorder;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Pratinjau cetak pelaksanaan asesmen.
 *
 * Template internal diberi label DRAFT karena template resmi LSP belum
 * tersedia. Data diambil dari snapshot dan catatan yang tersimpan.
 */
class AssessmentExecutionPrintController extends Controller
{
    public function __construct(
        private readonly DocumentationCompletenessService $completeness,
        private readonly ExecutionHistoryRecorder $histories,
    ) {}

    public function show(Request $request, Assessment $execution): View
    {
        Gate::authorize('viewExecution', $execution);

        $execution->load([
            'applicant',
            'registration',
            'scheme',
            'schemeVersion',
            'schedule.mitra',
            'schedule.tuk',
            'leadAssessor.user',
            'executionAssessors.assessor.user',
            'plan',
            'executionInstruments.instrument',
            'executionInstruments.responses',
            'criteria.unit',
            'criteria.element',
            'criteria.performanceCriterion',
            'evidences',
            'observations.performanceCriterion',
        ]);

        $this->histories->record(
            $execution,
            'printed',
            $execution->status?->value,
            $execution->status?->value,
            'Pratinjau cetak dokumentasi pelaksanaan dibuat.',
            $request->user(),
            ['template' => 'internal-draft', 'version' => '1.0'],
        );

        return view('assessment-executions.print', [
            'execution' => $execution,
            'completeness' => $this->completeness->evaluate($execution),
            'printedAt' => now(),
        ]);
    }
}
