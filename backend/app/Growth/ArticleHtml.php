<?php

namespace App\Growth;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/** Article HTML from the admin editor, cleaned to a safe set of tags before it reaches the site. */
class ArticleHtml
{
    private HtmlSanitizer $sanitizer;

    public function __construct()
    {
        $config = (new HtmlSanitizerConfig)
            ->allowSafeElements()
            ->allowElement('a', ['href', 'title'])
            ->allowElement('img', ['src', 'alt', 'width', 'height'])
            ->allowElement('figure')->allowElement('figcaption')
            ->allowElement('table')->allowElement('thead')->allowElement('tbody')->allowElement('tr')
            ->allowElement('th', ['colspan', 'rowspan'])->allowElement('td', ['colspan', 'rowspan'])
            ->allowLinkSchemes(['https', 'http', 'mailto', 'tel'])
            ->allowMediaSchemes(['https', 'http'])
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            ->forceAttribute('a', 'rel', 'noopener')
            ->withMaxInputLength(500_000);
        $this->sanitizer = new HtmlSanitizer($config);
    }

    public function clean(string $html): string
    {
        return $this->sanitizer->sanitize($html);
    }

    /** h2/h3 headings for a table of contents; ids are added to the headings in the returned HTML. */
    public function withToc(string $html): array
    {
        $toc = [];
        $n = 0;
        $html = preg_replace_callback('/<(h[23])>(.*?)<\/\1>/su', function ($m) use (&$toc, &$n) {
            $id = 's'.(++$n);
            $toc[] = ['id' => $id, 'level' => (int) $m[1][1], 'text' => html_entity_decode(strip_tags($m[2]))];

            return "<{$m[1]} id=\"{$id}\">{$m[2]}</{$m[1]}>";
        }, $html);

        return [$html, $toc];
    }
}
