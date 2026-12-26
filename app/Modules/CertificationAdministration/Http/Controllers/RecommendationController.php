<?php

namespace App\Modules\CertificationAdministration\Http\Controllers;

use App\Models\User;
use App\Modules\CertificationAdministration\Services\AssessmentAdminScopeService;
use App\Modules\CertificationAdministration\Services\PrintDocumentService;
use App\Modules\CertificationAdministration\Services\RecommendationDocumentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class RecommendationController extends Controller
{
    public function index(Request $request, AssessmentAdminScopeService $scope, RecommendationDocumentService $recommendations): View
    {
        /** @var User $user */
        $user = $request->user();
        $filters = $scope->filters($user, $request->query());

        $results = $recommendations->submittedResults($user)
            ->whereHas('execution.schedule', fn (Builder $q) => $scope->applyScheduleFilters($q, $filters))
            ->with(['execution.schedule.tuk', 'execution.schedule.scheme', 'execution.applicant', 'registration.applicant', 'scheme', 'schemeVersion', 'leadAssessor.user'])
            ->orderByDesc('id')
            ->paginate((int) config('sim_serti.assessment_admin.per_page', 20))
            ->withQueryString();

        return view('certification-administration.recommendations.index', [
            'filters' => $filters,
            'options' => $scope->options($user),
            'results' => $results,
        ]);
    }

    public function show(Request $request, AssessmentAdminScopeService $scope, RecommendationDocumentService $recommendations, PrintDocumentService $print, int $result): View
    {
        /** @var User $user */
        $user = $request->user();
        $model = $scope->result($user, $result);
        $recommendations->assertSubmitted($model);
        $document = $recommendations->ensureDocument($user, $model);

        return $print->view([
            ...$recommendations->presentData($model, $document),
            'preview' => true,
        ]);
    }

    public function print(Request $request, AssessmentAdminScopeService $scope, RecommendationDocumentService $recommendations, PrintDocumentService $print, int $result): View
    {
        /** @var User $user */
        $user = $request->user();
        $model = $scope->result($user, $result);
        $recommendations->assertSubmitted($model);
        $document = $recommendations->ensureDocument($user, $model);
        $document = $recommendations->recordPrint($document, $user, $request, 'html');

        return $print->view([
            ...$recommendations->presentData($model, $document),
            'autoPrint' => true,
        ]);
    }

    public function pdf(Request $request, AssessmentAdminScopeService $scope, RecommendationDocumentService $recommendations, PrintDocumentService $print, int $result): Response
    {
        /** @var User $user */
        $user = $request->user();
        $model = $scope->result($user, $result);
        $recommendations->assertSubmitted($model);
        $document = $recommendations->ensureDocument($user, $model);
        $document = $recommendations->recordPrint($document, $user, $request, 'pdf');
        $data = $recommendations->presentData($model, $document);

        return $print->pdf($data, $data['filename']);
    }

    public function docx(Request $request, AssessmentAdminScopeService $scope, RecommendationDocumentService $recommendations, PrintDocumentService $print, int $result): Response
    {
        /** @var User $user */
        $user = $request->user();
        $model = $scope->result($user, $result);
        $recommendations->assertSubmitted($model);
        $document = $recommendations->ensureDocument($user, $model);
        $document = $recommendations->recordPrint($document, $user, $request, 'docx');
        $data = $recommendations->presentData($model, $document);

        return $print->docx($data, $data['filename']);
    }
}
