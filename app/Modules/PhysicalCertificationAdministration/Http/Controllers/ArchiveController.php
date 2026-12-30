<?php

namespace App\Modules\PhysicalCertificationAdministration\Http\Controllers;

use App\Models\User;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentRecord;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalReportPackage;
use App\Modules\PhysicalCertificationAdministration\Services\PhysicalAdminScopeService;
use App\Modules\PhysicalCertificationAdministration\Support\DocumentType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class ArchiveController extends Controller
{
    public function index(Request $request, PhysicalAdminScopeService $scope): View
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($scope->isAllowed($user), 403);
        $filters = $scope->filters($user, $request->query());

        $type = $request->query('document_type');
        if (! is_string($type) || ! array_key_exists($type, DocumentType::options())) {
            $type = null;
        }

        $documents = $scope->documents($user)
            ->whereIn('status', ['final', 'printed', 'archived'])
            ->whereHas('schedule', fn (Builder $q) => $scope->applyScheduleFilters($q, $filters))
            ->when($type, fn (Builder $q, $t) => $q->where('document_type', $t))
            ->with(['schedule', 'tuk', 'scheme', 'finalizer'])
            ->orderByDesc('finalized_at')
            ->orderByDesc('id')
            ->paginate((int) config('sim_serti.physical_admin.per_page', 20), ['*'], 'documents_page')
            ->withQueryString();

        $packages = $scope->packages($user)
            ->whereIn('status', ['final', 'archived'])
            ->whereHas('schedule', fn (Builder $q) => $scope->applyScheduleFilters($q, $filters))
            ->with(['schedule', 'tuk', 'scheme', 'finalizer', 'items'])
            ->orderByDesc('finalized_at')
            ->orderByDesc('id')
            ->paginate((int) config('sim_serti.physical_admin.per_page', 20), ['*'], 'packages_page')
            ->withQueryString();

        return view('physical-certification-administration.archive', [
            'documents' => $documents,
            'packages' => $packages,
            'documentTypes' => DocumentType::options(),
            'selectedType' => $type,
            'filters' => $filters,
            'options' => $scope->options($user),
        ]);
    }
}
