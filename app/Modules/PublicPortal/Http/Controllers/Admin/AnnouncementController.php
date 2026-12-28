<?php

namespace App\Modules\PublicPortal\Http\Controllers\Admin;

use App\Models\User;
use App\Modules\PublicPortal\Http\Requests\AnnouncementRequest;
use App\Modules\PublicPortal\Models\PublicAnnouncement;
use App\Modules\PublicPortal\Services\PublicContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    public function __construct(private readonly PublicContentService $content) {}

    public function index(): View
    {
        return view('public-portal.admin.announcements.index', [
            'announcements' => PublicAnnouncement::query()->orderByDesc('published_at')->orderByDesc('id')->paginate(15),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', new PublicAnnouncement);

        return view('public-portal.admin.announcements.form', ['announcement' => new PublicAnnouncement]);
    }

    public function store(AnnouncementRequest $request): RedirectResponse
    {
        Gate::authorize('create', new PublicAnnouncement);
        /** @var User $actor */
        $actor = $request->user();

        $this->content->saveAnnouncement(null, $request->validated(), $actor, $request);

        return redirect()->route('admin.public-portal.announcements.index')->with('success', 'Pengumuman berhasil dibuat.');
    }

    public function edit(PublicAnnouncement $announcement): View
    {
        Gate::authorize('update', $announcement);

        return view('public-portal.admin.announcements.form', ['announcement' => $announcement]);
    }

    public function update(AnnouncementRequest $request, PublicAnnouncement $announcement): RedirectResponse
    {
        Gate::authorize('update', $announcement);
        /** @var User $actor */
        $actor = $request->user();

        $this->content->saveAnnouncement($announcement, $request->validated(), $actor, $request);

        return redirect()->route('admin.public-portal.announcements.index')->with('success', 'Pengumuman berhasil diperbarui.');
    }

    public function destroy(Request $request, PublicAnnouncement $announcement): RedirectResponse
    {
        Gate::authorize('delete', $announcement);
        /** @var User $actor */
        $actor = $request->user();

        $this->content->delete($announcement, 'announcement', $actor, $request, 'pengumuman');

        return redirect()->route('admin.public-portal.announcements.index')->with('success', 'Pengumuman berhasil dihapus.');
    }

    public function publish(Request $request, PublicAnnouncement $announcement): RedirectResponse
    {
        Gate::authorize('publish', $announcement);
        /** @var User $actor */
        $actor = $request->user();

        $this->content->publish($announcement, 'announcement', $actor, $request);

        return back()->with('success', 'Pengumuman berhasil dipublikasikan.');
    }

    public function unpublish(Request $request, PublicAnnouncement $announcement): RedirectResponse
    {
        Gate::authorize('publish', $announcement);
        /** @var User $actor */
        $actor = $request->user();

        $this->content->unpublish($announcement, 'announcement', $actor, $request);

        return back()->with('success', 'Publikasi pengumuman berhasil ditarik.');
    }
}
