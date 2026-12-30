<?php

namespace App\Modules\PhysicalCertificationAdministration\Http\Controllers;

use App\Models\User;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentNumberSequence;
use App\Modules\PhysicalCertificationAdministration\Services\PhysicalAdminScopeService;
use App\Modules\PhysicalCertificationAdministration\Services\PhysicalDocumentNumberService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class NumberingController extends Controller
{
    public function __construct(
        private readonly PhysicalAdminScopeService $scope,
        private readonly PhysicalDocumentNumberService $numbers,
    ) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scope->isLspWide($user), 403);

        $year = (string) ($request->query('period') ?: now(config('sim_serti.physical_admin.timezone', 'Asia/Jakarta'))->format('Y'));
        if (! preg_match('/^\d{4}$/', $year)) {
            $year = now()->format('Y');
        }

        $defaults = $this->numbers->defaults();
        $sequences = PhysicalDocumentNumberSequence::query()->where('period', $year)->get()->keyBy('document_type');

        return view('physical-certification-administration.numbering', [
            'year' => $year,
            'defaults' => $defaults,
            'sequences' => $sequences,
            'types' => PhysicalDocumentNumberService::TYPES,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->scope->isLspWide($user), 403);

        $validated = $request->validate([
            'document_type' => ['required', Rule::in(array_keys(PhysicalDocumentNumberService::TYPES))],
            'period' => ['required', 'regex:/^\d{4}$/'],
            'prefix' => ['required', 'string', 'max:30'],
            'format' => ['required', 'string', 'max:120'],
            'sequence' => ['required', 'integer', 'min:0', 'max:999999999'],
            'sequence_length' => ['required', 'integer', 'min:1', 'max:10'],
            'organization_code' => ['required', 'string', 'max:30'],
        ]);

        $this->numbers->configure($validated['document_type'], $validated['period'], $validated, $user, $request);

        return back()->with('status', 'Konfigurasi penomoran diperbarui. Nomor yang sudah terbit tidak berubah.');
    }
}
