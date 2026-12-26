<?php

namespace App\Modules\CertificationAdministration\Http\Controllers;

use App\Enums\CertificationDecisionStatus;
use App\Models\User;
use App\Modules\CertificationAdministration\Services\AssessmentAdminScopeService;
use App\Modules\CertificationAdministration\Services\DecisionDocumentService;
use App\Modules\CertificationAdministration\Services\PrintDocumentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class DecisionController extends Controller
{
    public function index(Request $request, AssessmentAdminScopeService $scope): View
    {
        /** @var User $user */
        $user = $request->user();
        $filters = $scope->filters($user, $request->query());
        $extra = $request->validate([
            'decision_status' => ['nullable', 'string', 'in:'.implode(',', CertificationDecisionStatus::values())],
        ]);

        $decisions = $scope->dataScope()->certificationDecisions($user)
            ->with(['registration.applicant', 'applicant', 'scheme', 'schemeVersion', 'tuk', 'mitra', 'decider', 'assessmentExecution.schedule'])
            ->when($filters['date_from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date))
            ->when($filters['scheme_id'] ?? null, fn (Builder $q, $id) => $q->where('scheme_id', $id))
            ->when($filters['tuk_id'] ?? null, fn (Builder $q, $id) => $q->where('tuk_id', $id))
            ->when($filters['mitra_id'] ?? null, fn (Builder $q, $id) => $q->where('mitra_id', $id))
            ->when($extra['decision_status'] ?? null, fn (Builder $q, $status) => $q->where('decision_status', $status))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate((int) config('sim_serti.assessment_admin.per_page', 20))
            ->withQueryString();

        return view('certification-administration.decisions.index', [
            'filters' => $filters,
            'extra' => $extra,
            'options' => $scope->options($user),
            'decisions' => $decisions,
            'statusOptions' => CertificationDecisionStatus::options(),
        ]);
    }

    public function show(Request $request, AssessmentAdminScopeService $scope, DecisionDocumentService $decisions, PrintDocumentService $print, int $decision): View
    {
        /** @var User $user */
        $user = $request->user();
        $model = $scope->decision($user, $decision);
        $decisions->assertPrintable($model);
        $document = $decisions->ensureDocument($user, $model);

        return $print->view([
            ...$decisions->presentData($model, $document),
            'preview' => true,
        ]);
    }

    public function print(Request $request, AssessmentAdminScopeService $scope, DecisionDocumentService $decisions, PrintDocumentService $print, int $decision): View
    {
        /** @var User $user */
        $user = $request->user();
        $model = $scope->decision($user, $decision);
        $decisions->assertPrintable($model);
        $document = $decisions->ensureDocument($user, $model);
        $document = $decisions->recordPrint($document, $user, $request, 'html');

        return $print->view([
            ...$decisions->presentData($model, $document),
            'autoPrint' => true,
        ]);
    }

    public function pdf(Request $request, AssessmentAdminScopeService $scope, DecisionDocumentService $decisions, PrintDocumentService $print, int $decision): Response
    {
        /** @var User $user */
        $user = $request->user();
        $model = $scope->decision($user, $decision);
        $decisions->assertPrintable($model);
        $document = $decisions->ensureDocument($user, $model);
        $document = $decisions->recordPrint($document, $user, $request, 'pdf');
        $data = $decisions->presentData($model, $document);

        return $print->pdf($data, $data['filename']);
    }

    public function docx(Request $request, AssessmentAdminScopeService $scope, DecisionDocumentService $decisions, PrintDocumentService $print, int $decision): Response
    {
        /** @var User $user */
        $user = $request->user();
        $model = $scope->decision($user, $decision);
        $decisions->assertPrintable($model);
        $document = $decisions->ensureDocument($user, $model);
        $document = $decisions->recordPrint($document, $user, $request, 'docx');
        $data = $decisions->presentData($model, $document);

        return $print->docx($data, $data['filename']);
    }
}
