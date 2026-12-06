<?php

namespace Syntadox\Docs\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Str;

class DocumentRenderer
{
    public function __construct(
        private readonly DocumentationBlockRenderer $blocks,
        private readonly DocumentationImages $images,
    ) {}

    public function render(?string $content): RenderedDocument
    {
        $html = $this->blocks->render(
            $this->images->rewriteLegacyUrls($content ?? '')
        );

        if (trim($html) === '') {
            return new RenderedDocument('', []);
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML(
            '<?xml encoding="UTF-8"><div id="docs-root">'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($dom);

        $images = $xpath->query('//*[@id="docs-root"]//img');
        $imageIndex = 0;

        foreach ($images as $image) {
            if (! $image instanceof DOMElement) {
                continue;
            }

            $image->setAttribute('class', trim(
                $image->getAttribute('class').' docs-image'
            ));
            $image->setAttribute(
                'data-docs-image-index',
                (string) $imageIndex++
            );

            $next = $image->nextSibling;

            if (! $next || $next->nodeType !== XML_TEXT_NODE) {
                continue;
            }

            $text = $next->nodeValue ?? '';

            if (
                preg_match(
                    '/^\s*\{width=(\d+)(%|px)\}/u',
                    $text,
                    $matches
                ) !== 1
            ) {
                continue;
            }

            $number = (int) $matches[1];
            $unit = $matches[2];

            $valid = $unit === '%'
                ? $number >= (int) config('syntadox.images.resize.min_percent', 10)
                    && $number <= (int) config('syntadox.images.resize.max_percent', 100)
                : $number >= (int) config('syntadox.images.resize.min_px', 50)
                    && $number <= (int) config('syntadox.images.resize.max_px', 2400);

            if (! $valid) {
                continue;
            }

            $image->setAttribute(
                'style',
                'width:'.$number.$unit.';max-width:100%;height:auto;'
            );
            $image->setAttribute('data-docs-image-width', $number.$unit);

            $next->nodeValue = preg_replace(
                '/^\s*\{width=\d+(?:%|px)\}/u',
                '',
                $text,
                1
            ) ?? $text;
        }

        $codeBlocks = $xpath->query('//*[@id="docs-root"]//pre/code');

        foreach ($codeBlocks as $code) {
            if (! $code instanceof DOMElement) {
                continue;
            }

            $pre = $code->parentNode;

            if (! $pre instanceof DOMElement || strtolower($pre->tagName) !== 'pre') {
                continue;
            }

            $language = $this->codeLanguage($code);
            $wrapper = $dom->createElement('div');
            $wrapper->setAttribute('class', 'docs-code-block');

            $header = $dom->createElement('div');
            $header->setAttribute('class', 'docs-code-header');

            if ($language !== null) {
                $wrapper->setAttribute('data-language', $language);

                $label = $dom->createElement(
                    'span',
                    $this->codeLanguageLabel($language)
                );
                $label->setAttribute('class', 'docs-code-language');
                $header->appendChild($label);
            }

            $copyButton = $dom->createElement(
                'button',
                (string) config('syntadox.code.copy.label', 'Copy')
            );
            $copyButton->setAttribute('type', 'button');
            $copyButton->setAttribute('class', 'docs-code-copy');
            $copyButton->setAttribute(
                'data-copied-label',
                (string) config('syntadox.code.copy.copied_label', 'Copied!')
            );
            $copyButton->setAttribute(
                'aria-label',
                (string) config('syntadox.code.copy.aria_label', 'Copy code')
            );

            $header->appendChild($copyButton);
            $wrapper->appendChild($header);

            $pre->parentNode?->insertBefore($wrapper, $pre);
            $wrapper->appendChild($pre);
        }

        $headings = $xpath->query('//*[@id="docs-root"]//*[self::h2 or self::h3]');
        $toc = [];
        $used = [];

        foreach ($headings as $heading) {
            if (! $heading instanceof DOMElement) {
                continue;
            }

            $base = Str::slug(trim($heading->textContent)) ?: 'section';
            $id = $base;
            $i = 2;
            while (isset($used[$id])) {
                $id = $base.'-'.$i++;
            }
            $used[$id] = true;
            $heading->setAttribute('id', $id);

            $toc[] = [
                'level' => strtolower($heading->tagName) === 'h3' ? 3 : 2,
                'title' => trim($heading->textContent),
                'anchor' => $id,
            ];
        }

        $root = $dom->getElementById('docs-root');
        $rendered = '';
        if ($root) {
            foreach ($root->childNodes as $child) {
                $rendered .= $dom->saveHTML($child);
            }
        }

        return new RenderedDocument($rendered, $toc);
    }

    private function codeLanguage(DOMElement $code): ?string
    {
        $class = $code->getAttribute('class');

        if (
            preg_match(
                '/(?:^|\s)language-([A-Za-z0-9_+#.-]+)/',
                $class,
                $matches
            ) !== 1
        ) {
            return null;
        }

        return strtolower($matches[1]);
    }

    private function codeLanguageLabel(string $language): string
    {
        $labels = config('syntadox.code.languages', []);

        return (string) ($labels[$language] ?? strtoupper($language));
    }
}
