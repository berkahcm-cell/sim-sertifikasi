<?php

namespace App\Modules\CertificationAdministration\Http\Controllers;

use App\Models\User;
use App\Modules\CertificationAdministration\Services\AssessmentAdminScopeService;
use App\Modules\CertificationAdministration\Services\AttendanceService;
use App\Modules\CertificationAdministration\Services\PrintDocumentService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class AttendanceController extends Controller
{
    public function applicantIndex(Request $request, AssessmentAdminScopeService $scope): View
    {
        return $this->indexView($request, $scope, false);
    }

    public function assessorIndex(Request $request, AssessmentAdminScopeService $scope): View
    {
        return $this->indexView($request, $scope, true);
    }

    public function applicantShow(Request $request, AssessmentAdminScopeService $scope, AttendanceService $attendance, PrintDocumentService $print, int $schedule): View
    {
        return $this->showView($request, $scope, $attendance, $print, $schedule, false);
    }

    public function assessorShow(Request $request, AssessmentAdminScopeService $scope, AttendanceService $attendance, PrintDocumentService $print, int $schedule): View
    {
        return $this->showView($request, $scope, $attendance, $print, $schedule, true);
    }

    public function applicantPrint(Request $request, AssessmentAdminScopeService $scope, AttendanceService $attendance, PrintDocumentService $print, int $schedule): View
    {
        return $this->printView($request, $scope, $attendance, $print, $schedule, false);
    }

    public function assessorPrint(Request $request, AssessmentAdminScopeService $scope, AttendanceService $attendance, PrintDocumentService $print, int $schedule): View
    {
        return $this->printView($request, $scope, $attendance, $print, $schedule, true);
    }

    public function applicantPdf(Request $request, AssessmentAdminScopeService $scope, AttendanceService $attendance, PrintDocumentService $print, int $schedule): Response
    {
        return $this->pdfResponse($request, $scope, $attendance, $print, $schedule, false);
    }

    public function assessorPdf(Request $request, AssessmentAdminScopeService $scope, AttendanceService $attendance, PrintDocumentService $print, int $schedule): Response
    {
        return $this->pdfResponse($request, $scope, $attendance, $print, $schedule, true);
    }

    public function applicantDocx(Request $request, AssessmentAdminScopeService $scope, AttendanceService $attendance, PrintDocumentService $print, int $schedule): Response
    {
        return $this->docxResponse($request, $scope, $attendance, $print, $schedule, false);
    }

    public function assessorDocx(Request $request, AssessmentAdminScopeService $scope, AttendanceService $attendance, PrintDocumentService $print, int $schedule): Response
    {
        return $this->docxResponse($request, $scope, $attendance, $print, $schedule, true);
    }

    private function indexView(Request $request, AssessmentAdminScopeService $scope, bool $assessor): View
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

        return view('certification-administration.attendance.index', [
            'filters' => $filters,
            'options' => $scope->options($user),
            'schedules' => $schedules,
            'assessor' => $assessor,
        ]);
    }

    private function showView(Request $request, AssessmentAdminScopeService $scope, AttendanceService $attendance, PrintDocumentService $print, int $scheduleId, bool $assessor): View
    {
        /** @var User $user */
        $user = $request->user();
        $schedule = $scope->schedule($user, $scheduleId);
        $document = $attendance->ensureDocument($user, $schedule, $assessor);
        $data = $attendance->presentData($user, $schedule, $document, $assessor);

        return $print->view([
            ...$data,
            'preview' => true,
        ]);
    }

    private function printView(Request $request, AssessmentAdminScopeService $scope, AttendanceService $attendance, PrintDocumentService $print, int $scheduleId, bool $assessor): View
    {
        /** @var User $user */
        $user = $request->user();
        $schedule = $scope->schedule($user, $scheduleId);
        $document = $attendance->ensureDocument($user, $schedule, $assessor);
        $document = $attendance->recordPrint($document, $user, $request, 'html');
        $data = $attendance->presentData($user, $schedule, $document, $assessor);

        return $print->view([
            ...$data,
            'autoPrint' => true,
        ]);
    }

    private function pdfResponse(Request $request, AssessmentAdminScopeService $scope, AttendanceService $attendance, PrintDocumentService $print, int $scheduleId, bool $assessor): Response
    {
        /** @var User $user */
        $user = $request->user();
        $schedule = $scope->schedule($user, $scheduleId);
        $document = $attendance->ensureDocument($user, $schedule, $assessor);
        $document = $attendance->recordPrint($document, $user, $request, 'pdf');
        $data = $attendance->presentData($user, $schedule, $document, $assessor);

        return $print->pdf($data, $data['filename']);
    }

    private function docxResponse(Request $request, AssessmentAdminScopeService $scope, AttendanceService $attendance, PrintDocumentService $print, int $scheduleId, bool $assessor): Response
    {
        /** @var User $user */
        $user = $request->user();
        $schedule = $scope->schedule($user, $scheduleId);
        $document = $attendance->ensureDocument($user, $schedule, $assessor);
        $document = $attendance->recordPrint($document, $user, $request, 'docx');
        $data = $attendance->presentData($user, $schedule, $document, $assessor);

        return $print->docx($data, $data['filename']);
    }
}
