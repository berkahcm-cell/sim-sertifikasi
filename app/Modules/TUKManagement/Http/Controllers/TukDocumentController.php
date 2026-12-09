<?php

namespace App\Modules\TUKManagement\Http\Controllers;

use App\Enums\DocumentStatus;
use App\Enums\TukDocumentType;
use App\Models\User;
use App\Modules\TUKManagement\Http\Requests\StoreTukDocumentRequest;
use App\Modules\TUKManagement\Http\Requests\VerifyTukDocumentRequest;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\TUKManagement\Services\TukDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TukDocumentController extends Controller
{
    public function __construct(
        private readonly TukDocumentService $documents,
    ) {}

    public function index(Request $request, Tuk $tuk): View
    {
        Gate::authorize('view', $tuk);

        return view('tuks.documents', [
            'tuk' => $tuk,
            'documents' => $tuk->documents()->with('uploader')->latest()->get(),
            'types' => TukDocumentType::options(),
            'verificationStatuses' => DocumentStatus::cases(),
            'maxKb' => (int) config('sim_serti.tuk_document_max_kb', 5120),
            'allowedMimes' => config('sim_serti.tuk_document_mimes', 'pdf,jpg,jpeg,png,doc,docx'),
            'canManage' => $request->user()?->can('manageDocuments', $tuk) ?? false,
        ]);
    }

    public function store(StoreTukDocumentRequest $request, Tuk $tuk): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $this->documents->store(
            $tuk,
            $request->file('document'),
            TukDocumentType::from($request->validated('type')),
            $request->validated('notes'),
            $actor,
            $request,
        );

        return redirect()->route('tuks.documents.index', $tuk)
            ->with('success', 'Dokumen TUK berhasil diunggah ke penyimpanan privat.');
    }

    public function download(Request $request, Tuk $tuk, int $document): StreamedResponse
    {
        Gate::authorize('downloadDocument', $tuk);

        $file = $tuk->documents()->whereKey($document)->firstOrFail();
        $disk = Storage::disk($file->disk);

        abort_unless($disk->exists($file->path), 404);

        return $disk->download($file->path, $file->original_name, [
            'Content-Type' => $file->mime_type,
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function verify(VerifyTukDocumentRequest $request, Tuk $tuk, int $document): RedirectResponse
    {
        $file = $tuk->documents()->whereKey($document)->firstOrFail();

        /** @var User $actor */
        $actor = $request->user();

        $this->documents->verify(
            $tuk,
            $file,
            DocumentStatus::from($request->validated('verification_status')),
            $request->validated('verification_notes'),
            $actor,
            $request,
        );

        return redirect()->route('tuks.documents.index', $tuk)
            ->with('success', 'Status verifikasi dokumen berhasil diperbarui.');
    }

    public function destroy(Request $request, Tuk $tuk, int $document): RedirectResponse
    {
        Gate::authorize('manageDocuments', $tuk);

        $file = $tuk->documents()->whereKey($document)->firstOrFail();

        /** @var User $actor */
        $actor = $request->user();

        $this->documents->delete($tuk, $file, $actor, $request);

        return redirect()->route('tuks.documents.index', $tuk)
            ->with('success', 'Dokumen TUK berhasil dihapus dan aktivitasnya dicatat.');
    }
}
