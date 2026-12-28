<?php

namespace App\Modules\PublicPortal\Http\Controllers\Admin;

use App\Models\User;
use App\Modules\PublicPortal\Http\Requests\FaqRequest;
use App\Modules\PublicPortal\Models\PublicFaq;
use App\Modules\PublicPortal\Services\PublicContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class FaqController extends Controller
{
    public function __construct(private readonly PublicContentService $content) {}

    public function index(): View
    {
        return view('public-portal.admin.faqs.index', [
            'faqs' => PublicFaq::query()->orderBy('sort_order')->orderByDesc('id')->paginate(15),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', new PublicFaq);

        return view('public-portal.admin.faqs.form', ['faq' => new PublicFaq]);
    }

    public function store(FaqRequest $request): RedirectResponse
    {
        Gate::authorize('create', new PublicFaq);
        /** @var User $actor */
        $actor = $request->user();

        $this->content->saveFaq(null, $request->validated(), $actor, $request);

        return redirect()->route('admin.public-portal.faqs.index')->with('success', 'FAQ berhasil dibuat.');
    }

    public function edit(PublicFaq $faq): View
    {
        Gate::authorize('update', $faq);

        return view('public-portal.admin.faqs.form', ['faq' => $faq]);
    }

    public function update(FaqRequest $request, PublicFaq $faq): RedirectResponse
    {
        Gate::authorize('update', $faq);
        /** @var User $actor */
        $actor = $request->user();

        $this->content->saveFaq($faq, $request->validated(), $actor, $request);

        return redirect()->route('admin.public-portal.faqs.index')->with('success', 'FAQ berhasil diperbarui.');
    }

    public function destroy(Request $request, PublicFaq $faq): RedirectResponse
    {
        Gate::authorize('delete', $faq);
        /** @var User $actor */
        $actor = $request->user();

        $this->content->delete($faq, 'faq', $actor, $request, 'FAQ');

        return redirect()->route('admin.public-portal.faqs.index')->with('success', 'FAQ berhasil dihapus.');
    }

    public function publish(Request $request, PublicFaq $faq): RedirectResponse
    {
        Gate::authorize('publish', $faq);
        /** @var User $actor */
        $actor = $request->user();

        $this->content->publish($faq, 'faq', $actor, $request);

        return back()->with('success', 'FAQ berhasil dipublikasikan.');
    }

    public function unpublish(Request $request, PublicFaq $faq): RedirectResponse
    {
        Gate::authorize('publish', $faq);
        /** @var User $actor */
        $actor = $request->user();

        $this->content->unpublish($faq, 'faq', $actor, $request);

        return back()->with('success', 'Publikasi FAQ berhasil ditarik.');
    }
}
