<?php

namespace App\Modules\PublicPortal\Http\Controllers\Admin;

use App\Models\User;
use App\Modules\PublicPortal\Http\Requests\GuideRequest;
use App\Modules\PublicPortal\Models\PublicGuide;
use App\Modules\PublicPortal\Services\PublicContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class GuideController extends Controller
{
    public function __construct(private readonly PublicContentService $content) {}

    public function index(): View
    {
        return view('public-portal.admin.guides.index', [
            'guides' => PublicGuide::query()->orderBy('sort_order')->orderByDesc('id')->paginate(15),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', new PublicGuide);

        return view('public-portal.admin.guides.form', ['guide' => new PublicGuide]);
    }

    public function store(GuideRequest $request): RedirectResponse
    {
        Gate::authorize('create', new PublicGuide);
        /** @var User $actor */
        $actor = $request->user();

        $this->content->saveGuide(null, $request->validated(), $actor, $request);

        return redirect()->route('admin.public-portal.guides.index')->with('success', 'Panduan berhasil dibuat.');
    }

    public function edit(PublicGuide $guide): View
    {
        Gate::authorize('update', $guide);

        return view('public-portal.admin.guides.form', ['guide' => $guide]);
    }

    public function update(GuideRequest $request, PublicGuide $guide): RedirectResponse
    {
        Gate::authorize('update', $guide);
        /** @var User $actor */
        $actor = $request->user();

        $this->content->saveGuide($guide, $request->validated(), $actor, $request);

        return redirect()->route('admin.public-portal.guides.index')->with('success', 'Panduan berhasil diperbarui.');
    }

    public function destroy(Request $request, PublicGuide $guide): RedirectResponse
    {
        Gate::authorize('delete', $guide);
        /** @var User $actor */
        $actor = $request->user();

        $this->content->delete($guide, 'guide', $actor, $request, 'panduan');

        return redirect()->route('admin.public-portal.guides.index')->with('success', 'Panduan berhasil dihapus.');
    }

    public function publish(Request $request, PublicGuide $guide): RedirectResponse
    {
        Gate::authorize('publish', $guide);
        /** @var User $actor */
        $actor = $request->user();

        $this->content->publish($guide, 'guide', $actor, $request);

        return back()->with('success', 'Panduan berhasil dipublikasikan.');
    }

    public function unpublish(Request $request, PublicGuide $guide): RedirectResponse
    {
        Gate::authorize('publish', $guide);
        /** @var User $actor */
        $actor = $request->user();

        $this->content->unpublish($guide, 'guide', $actor, $request);

        return back()->with('success', 'Publikasi panduan berhasil ditarik.');
    }
}
