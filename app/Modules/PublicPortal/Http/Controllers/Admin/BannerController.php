<?php

namespace App\Modules\PublicPortal\Http\Controllers\Admin;

use App\Models\User;
use App\Modules\PublicPortal\Http\Requests\BannerRequest;
use App\Modules\PublicPortal\Models\PublicBanner;
use App\Modules\PublicPortal\Services\PublicContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BannerController extends Controller
{
    public function __construct(private readonly PublicContentService $content) {}

    public function index(): View
    {
        return view('public-portal.admin.banners.index', [
            'banners' => PublicBanner::query()->orderBy('sort_order')->orderByDesc('id')->paginate(15),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', new PublicBanner);

        return view('public-portal.admin.banners.form', ['banner' => new PublicBanner]);
    }

    public function store(BannerRequest $request): RedirectResponse
    {
        Gate::authorize('create', new PublicBanner);
        /** @var User $actor */
        $actor = $request->user();

        $this->content->saveBanner(null, $request->validated(), $actor, $request);

        return redirect()->route('admin.public-portal.banners.index')->with('success', 'Banner berhasil dibuat.');
    }

    public function edit(PublicBanner $banner): View
    {
        Gate::authorize('update', $banner);

        return view('public-portal.admin.banners.form', ['banner' => $banner]);
    }

    public function update(BannerRequest $request, PublicBanner $banner): RedirectResponse
    {
        Gate::authorize('update', $banner);
        /** @var User $actor */
        $actor = $request->user();

        $this->content->saveBanner($banner, $request->validated(), $actor, $request);

        return redirect()->route('admin.public-portal.banners.index')->with('success', 'Banner berhasil diperbarui.');
    }

    public function destroy(Request $request, PublicBanner $banner): RedirectResponse
    {
        Gate::authorize('delete', $banner);
        /** @var User $actor */
        $actor = $request->user();

        $this->content->delete($banner, 'banner', $actor, $request, 'banner');

        return redirect()->route('admin.public-portal.banners.index')->with('success', 'Banner berhasil dihapus.');
    }

    public function publish(Request $request, PublicBanner $banner): RedirectResponse
    {
        Gate::authorize('publish', $banner);
        /** @var User $actor */
        $actor = $request->user();

        $this->content->publish($banner, 'banner', $actor, $request);

        return back()->with('success', 'Banner berhasil dipublikasikan.');
    }

    public function unpublish(Request $request, PublicBanner $banner): RedirectResponse
    {
        Gate::authorize('publish', $banner);
        /** @var User $actor */
        $actor = $request->user();

        $this->content->unpublish($banner, 'banner', $actor, $request);

        return back()->with('success', 'Publikasi banner berhasil ditarik.');
    }
}
