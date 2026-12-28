<?php

namespace App\Modules\PublicPortal\Services;

/**
 * Sanitasi HTML konten CMS portal publik. Mengizinkan tag artikel dasar dan
 * membuang atribut event/javascript URL untuk mencegah XSS.
 */
class HtmlSanitizer
{
    private const ALLOWED_TAGS = '<p><br><strong><b><em><i><u><h2><h3><h4><ul><ol><li><a><blockquote><code><pre><table><thead><tbody><tr><th><td><span><div>';

    public function clean(?string $html): string
    {
        $html = (string) $html;

        if (trim($html) === '') {
            return '';
        }

        // Buang elemen berbahaya beserta isinya terlebih dahulu.
        $html = preg_replace('#<(script|style|iframe|object|embed|form|input|textarea|button|svg|math|link|meta)\b[^>]*>.*?</\1>#is', '', $html) ?? '';
        $html = preg_replace('#<(script|style|iframe|object|embed|form|input|textarea|button|svg|math|link|meta)\b[^>]*/?>#is', '', $html) ?? '';
        $html = strip_tags($html, self::ALLOWED_TAGS);

        // Bersihkan atribut berbahaya dan event handler.
        $html = preg_replace('/\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? '';
        $html = preg_replace('/\s+(srcdoc|formaction|xlink:href)\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? '';
        $html = preg_replace('/javascript\s*:/i', '', $html) ?? '';
        $html = preg_replace('/data\s*:\s*text\/html/i', '', $html) ?? '';

        // Hanya izinkan atribut href, title, target, rel pada anchor.
        $html = preg_replace_callback('/<a\b([^>]*)>/i', function (array $matches): string {
            $attrs = $matches[1];
            $href = '';
            $title = '';

            if (preg_match('/\bhref\s*=\s*("([^"]*)"|\'([^\']*)\'|([^\s>]+))/i', $attrs, $hrefMatch)) {
                $candidate = trim($hrefMatch[2] ?? $hrefMatch[3] ?? $hrefMatch[4] ?? '');
                if (preg_match('#^(https?://|mailto:|tel:|/|\#)#i', $candidate) === 1) {
                    $href = htmlspecialchars($candidate, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                }
            }

            if (preg_match('/\btitle\s*=\s*("([^"]*)"|\'([^\']*)\')/i', $attrs, $titleMatch)) {
                $title = htmlspecialchars($titleMatch[2] ?? $titleMatch[3] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            }

            if ($href === '') {
                return '<a>';
            }

            return '<a href="'.$href.'"'.($title !== '' ? ' title="'.$title.'"' : '').' rel="noopener noreferrer nofollow" target="_blank">';
        }, $html) ?? '';

        return trim($html);
    }

    public function plain(?string $text): string
    {
        return trim(strip_tags((string) $text));
    }
}
