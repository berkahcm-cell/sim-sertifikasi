<?php

namespace App\Modules\PartnerManagement\Http\Controllers;

use App\Enums\DocumentStatus;
use App\Enums\MitraDocumentType;
use App\Models\User;
use App\Modules\PartnerManagement\Http\Requests\StoreMitraDocumentRequest;
use App\Modules\PartnerManagement\Http\Requests\VerifyMitraDocumentRequest;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\PartnerManagement\Services\MitraDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MitraDocumentController extends Controller
{
    public function __construct(
        private readonly MitraDocumentService $documents,
    ) {}

    public function index(Mitra $mitra): View
    {
        Gate::authorize('view', $mitra);

        return view('mitras.documents', [
            'mitra' => $mitra,
            'documents' => $mitra->documents()->with('uploader')->latest()->get(),
            'types' => MitraDocumentType::options(),
            'verificationStatuses' => DocumentStatus::cases(),
            'maxKb' => (int) config('sim_serti.mitra_document_max_kb', 5120),
            'allowedMimes' => config('sim_serti.mitra_document_mimes', 'pdf,jpg,jpeg,png,doc,docx'),
        ]);
    }

    public function store(StoreMitraDocumentRequest $request, Mitra $mitra): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $this->documents->store(
            $mitra,
            $request->file('document'),
            MitraDocumentType::from($request->validated('type')),
            $request->validated('notes'),
            $actor,
            $request,
        );

        return redirect()->route('mitras.documents.index', $mitra)
            ->with('success', 'Dokumen mitra berhasil diunggah ke penyimpanan privat.');
    }

    public function download(Request $request, Mitra $mitra, int $document): StreamedResponse
    {
        Gate::authorize('downloadDocument', $mitra);

        $file = $mitra->documents()->whereKey($document)->firstOrFail();
        $disk = Storage::disk($file->disk);

        abort_unless($disk->exists($file->path), 404);

        return $disk->download($file->path, $file->original_name, [
            'Content-Type' => $file->mime_type,
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(Request $request, Mitra $mitra, int $document): RedirectResponse
    {
        Gate::authorize('manageDocuments', $mitra);

        $file = $mitra->documents()->whereKey($document)->firstOrFail();

        /** @var User $actor */
        $actor = $request->user();

        $this->documents->delete($mitra, $file, $actor, $request);

        return redirect()->route('mitras.documents.index', $mitra)
            ->with('success', 'Dokumen mitra berhasil dihapus dan aktivitasnya dicatat.');
    }

    public function verify(VerifyMitraDocumentRequest $request, Mitra $mitra, int $document): RedirectResponse
    {
        $file = $mitra->documents()->whereKey($document)->firstOrFail();

        /** @var User $actor */
        $actor = $request->user();

        $this->documents->verify(
            $mitra,
            $file,
            DocumentStatus::from($request->validated('verification_status')),
            $request->validated('verification_notes'),
            $actor,
            $request,
        );

        return redirect()->route('mitras.documents.index', $mitra)
            ->with('success', 'Status verifikasi dokumen berhasil diperbarui.');
    }
}
