<?php

namespace App\Modules\PublicPortal\Http\Controllers\Public;

use App\Modules\PublicPortal\Models\PublicGuide;
use App\Modules\PublicPortal\Services\PublicPortalService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GuideController extends Controller
{
    public function index(Request $request, PublicPortalService $portal): View
    {
        $filters = [
            'search' => mb_substr(trim((string) $request->query('search', $request->query('q', ''))), 0, 120),
            'category' => mb_substr(trim((string) $request->query('category', '')), 0, 100),
        ];

        $categories = $portal->guideCategories();

        if ($filters['category'] !== '' && ! $categories->contains($filters['category'])) {
            $filters['category'] = '';
        }

        return view('public-portal.guides.index', [
            'identity' => $portal->identity(),
            'guides' => $portal->guides($filters),
            'categories' => $categories,
            'faqs' => $portal->faqs(),
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, string $slug, PublicPortalService $portal): View
    {
        $search = mb_substr(trim((string) $request->query('search', $request->query('q', ''))), 0, 120);
        $data = $portal->guideDetail($slug, $search !== '' ? $search : null);

        [$content, $toc] = $this->renderGuideContent((string) $data['guide']->content);

        return view('public-portal.guides.show', [
            'identity' => $portal->identity(),
            ...$data,
            'renderedContent' => $content,
            'toc' => $toc,
        ]);
    }

    public function pdf(string $slug): StreamedResponse
    {
        $guide = PublicGuide::query()->publiclyVisible()->where('slug', $slug)->firstOrFail();

        if (! $guide->pdf_path || ! Storage::disk('local')->exists($guide->pdf_path)) {
            abort(404);
        }

        return Storage::disk('local')->download(
            $guide->pdf_path,
            Str::slug($guide->title).'.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }

    /**
     * Menambahkan anchor pada subjudul konten untuk daftar isi (TOC).
     *
     * @return array{0: string, 1: array<int, array{id: string, level: int, title: string}>}
     */
    private function renderGuideContent(string $html): array
    {
        $toc = [];
        $counter = 0;

        $rendered = preg_replace_callback(
            '/<h([23])([^>]*)>(.*?)<\/h\1>/is',
            function (array $matches) use (&$toc, &$counter): string {
                $level = (int) $matches[1];
                $text = trim(html_entity_decode(strip_tags($matches[3]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

                if ($text === '') {
                    return $matches[0];
                }

                $counter++;
                $id = 'bagian-'.$counter;
                $toc[] = ['id' => $id, 'level' => $level, 'title' => $text];

                return '<h'.$level.' id="'.$id.'" class="h'.($level === 2 ? '4' : '5').' mt-4">'.$matches[3].'</h'.$level.'>';
            },
            $html,
        ) ?? $html;

        return [$rendered, $toc];
    }
}
