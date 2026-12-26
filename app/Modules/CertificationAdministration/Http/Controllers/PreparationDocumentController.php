<?php

namespace App\Modules\CertificationAdministration\Http\Controllers;

use App\Models\User;
use App\Modules\CertificationAdministration\Services\AssessmentAdminScopeService;
use App\Modules\CertificationAdministration\Services\PreparationDocumentService;
use App\Modules\CertificationAdministration\Services\PrintDocumentService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class PreparationDocumentController extends Controller
{
    public function index(Request $request, AssessmentAdminScopeService $scope): View
    {
        /** @var User $user */
        $user = $request->user();
        $filters = $scope->filters($user, $request->query());
        $schedules = $scope->applyScheduleFilters($scope->schedules($user), $filters)
            ->with(['scheme', 'tuk', 'mitra'])
            ->orderByDesc('assessment_date')
            ->orderByDesc('id')
            ->paginate((int) config('sim_serti.assessment_admin.per_page', 20))
            ->withQueryString();

        return view('certification-administration.preparation.index', [
            'filters' => $filters,
            'options' => $scope->options($user),
            'schedules' => $schedules,
        ]);
    }

    public function show(Request $request, AssessmentAdminScopeService $scope, PreparationDocumentService $preparation, PrintDocumentService $print, int $schedule): View
    {
        /** @var User $user */
        $user = $request->user();
        $model = $scope->schedule($user, $schedule);
        $document = $preparation->ensureDocument($user, $model);

        return $print->view([
            ...$preparation->presentData($model, $document),
            'preview' => true,
        ]);
    }

    public function print(Request $request, AssessmentAdminScopeService $scope, PreparationDocumentService $preparation, PrintDocumentService $print, int $schedule): View
    {
        /** @var User $user */
        $user = $request->user();
        $model = $scope->schedule($user, $schedule);
        $document = $preparation->ensureDocument($user, $model);
        $document = $preparation->recordPrint($document, $user, $request, 'html');

        return $print->view([
            ...$preparation->presentData($model, $document),
            'autoPrint' => true,
        ]);
    }

    public function pdf(Request $request, AssessmentAdminScopeService $scope, PreparationDocumentService $preparation, PrintDocumentService $print, int $schedule): Response
    {
        /** @var User $user */
        $user = $request->user();
        $model = $scope->schedule($user, $schedule);
        $document = $preparation->ensureDocument($user, $model);
        $document = $preparation->recordPrint($document, $user, $request, 'pdf');
        $data = $preparation->presentData($model, $document);

        return $print->pdf($data, $data['filename']);
    }

    public function docx(Request $request, AssessmentAdminScopeService $scope, PreparationDocumentService $preparation, PrintDocumentService $print, int $schedule): Response
    {
        /** @var User $user */
        $user = $request->user();
        $model = $scope->schedule($user, $schedule);
        $document = $preparation->ensureDocument($user, $model);
        $document = $preparation->recordPrint($document, $user, $request, 'docx');
        $data = $preparation->presentData($model, $document);

        return $print->docx($data, $data['filename']);
    }
}
