<?php

namespace App\Modules\PhysicalCertificationAdministration\Http\Controllers;

use App\Models\User;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentPrintLog;
use App\Modules\PhysicalCertificationAdministration\Services\PhysicalAdminScopeService;
use App\Modules\PhysicalCertificationAdministration\Support\DocumentType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class PrintHistoryController extends Controller
{
    public function index(Request $request, PhysicalAdminScopeService $scope): View
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($scope->isAllowed($user), 403);

        $type = $request->query('document_type');
        if (! is_string($type) || ! array_key_exists($type, DocumentType::options())) {
            $type = null;
        }

        $logs = PhysicalDocumentPrintLog::query()
            ->with(['document', 'printer'])
            ->when($scope->isTukAdmin($user), fn (Builder $q) => $q->where('tuk_id', $user->tuk_id))
            ->when($type, fn (Builder $q, $t) => $q->where('document_type', $t))
            ->orderByDesc('printed_at')
            ->orderByDesc('id')
            ->paginate((int) config('sim_serti.physical_admin.per_page', 20))
            ->withQueryString();

        return view('physical-certification-administration.print-history', [
            'logs' => $logs,
            'documentTypes' => DocumentType::options(),
            'selectedType' => $type,
        ]);
    }
}
