<?php

namespace App\Modules\CertificationAdministration\Http\Controllers;

use App\Models\User;
use App\Modules\CertificationAdministration\Services\AssessmentAdminScopeService;
use App\Modules\CertificationAdministration\Services\AssignmentLetterService;
use App\Modules\CertificationAdministration\Services\PrintDocumentService;
use App\Modules\Scheduling\Models\ScheduleAssessor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class AssignmentLetterController extends Controller
{
    public function index(Request $request, AssessmentAdminScopeService $scope): View
    {
        /** @var User $user */
        $user = $request->user();
        $filters = $scope->filters($user, $request->query());

        $query = ScheduleAssessor::query()
            ->whereIn('status', $scope->validAssignmentStatuses())
            ->whereIn('assessment_schedule_id', $scope->schedules($user)->select('id'))
            ->whereHas('schedule', fn (Builder $q) => $scope->applyScheduleFilters($q, $filters))
            ->with(['schedule.scheme', 'schedule.tuk', 'schedule.mitra', 'assessor.user']);

        if ($scope->isAssessor($user)) {
            $assessorId = $scope->assessorIdFor($user);
            $query->where('assessor_id', $assessorId ?? 0);
        }

        $assignments = $query->orderByDesc('assigned_at')->orderByDesc('id')
            ->paginate((int) config('sim_serti.assessment_admin.per_page', 20))
            ->withQueryString();

        return view('certification-administration.assignment-letters.index', [
            'filters' => $filters,
            'options' => $scope->options($user),
            'assignments' => $assignments,
        ]);
    }

    public function show(Request $request, AssessmentAdminScopeService $scope, AssignmentLetterService $letters, PrintDocumentService $print, int $assignment): View
    {
        /** @var User $user */
        $user = $request->user();
        $model = $scope->assignment($user, $assignment);
        $document = $letters->ensureDocument($user, $model);

        return $print->view([
            ...$letters->presentData($model, $document),
            'preview' => true,
        ]);
    }

    public function print(Request $request, AssessmentAdminScopeService $scope, AssignmentLetterService $letters, PrintDocumentService $print, int $assignment): View
    {
        /** @var User $user */
        $user = $request->user();
        $model = $scope->assignment($user, $assignment);
        $document = $letters->ensureDocument($user, $model);
        $document = $letters->recordPrint($document, $user, $request, 'html');

        return $print->view([
            ...$letters->presentData($model, $document),
            'autoPrint' => true,
        ]);
    }

    public function pdf(Request $request, AssessmentAdminScopeService $scope, AssignmentLetterService $letters, PrintDocumentService $print, int $assignment): Response
    {
        /** @var User $user */
        $user = $request->user();
        $model = $scope->assignment($user, $assignment);
        $document = $letters->ensureDocument($user, $model);
        $document = $letters->recordPrint($document, $user, $request, 'pdf');
        $data = $letters->presentData($model, $document);

        return $print->pdf($data, $data['filename']);
    }

    public function docx(Request $request, AssessmentAdminScopeService $scope, AssignmentLetterService $letters, PrintDocumentService $print, int $assignment): Response
    {
        /** @var User $user */
        $user = $request->user();
        $model = $scope->assignment($user, $assignment);
        $document = $letters->ensureDocument($user, $model);
        $document = $letters->recordPrint($document, $user, $request, 'docx');
        $data = $letters->presentData($model, $document);

        return $print->docx($data, $data['filename']);
    }
}
