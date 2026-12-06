<?php

namespace Syntadox\Docs\Services;

class DocumentationBlockRenderer
{
    private const CONTAINER_TYPES = [
        'warning',
        'tip',
        'info',
        'note',
        'details',
    ];

    public function __construct(
        private readonly MarkdownRenderer $markdown,
    ) {}

    public function render(?string $content): string
    {
        $lines = preg_split('/\R/u', $content ?? '') ?: [];
        $index = 0;

        return $this->renderLines($lines, $index);
    }

    private function renderLines(
        array $lines,
        int &$index,
        bool $stopAtClosingMarker = false,
    ): string {
        $html = '';
        $markdownBuffer = [];

        $flushMarkdown = function () use (&$html, &$markdownBuffer): void {
            if ($markdownBuffer === []) {
                return;
            }

            $html .= $this->markdown->render(implode("\n", $markdownBuffer));
            $markdownBuffer = [];
        };

        while ($index < count($lines)) {
            $line = $lines[$index];
            $trimmed = trim($line);

            if ($stopAtClosingMarker && $trimmed === '::') {
                $flushMarkdown();
                $index++;

                return $html;
            }

            if ($trimmed === '::space') {
                $flushMarkdown();
                $html .= $this->renderSpace();
                $index++;

                continue;
            }

            if (
                preg_match(
                    '/^::(warning|tip|info|note|details)(?:\s+(.+))?$/u',
                    $trimmed,
                    $matches
                ) === 1
            ) {
                $flushMarkdown();

                $type = $matches[1];
                $title = isset($matches[2])
                    ? trim($matches[2])
                    : null;

                $index++;
                $innerHtml = $this->renderLines($lines, $index, true);

                $html .= $type === 'details'
                    ? $this->renderDetails($title, $innerHtml)
                    : $this->renderCallout($type, $title, $innerHtml);

                continue;
            }

            $markdownBuffer[] = $line;
            $index++;
        }

        $flushMarkdown();

        return $html;
    }

    private function renderCallout(
        string $type,
        ?string $title,
        string $innerHtml,
    ): string {
        $settings = config("syntadox.blocks.{$type}", []);

        $title = $title !== null && $title !== ''
            ? $title
            : ($settings['title'] ?? null);

        $style = $this->styleVariables($settings);
        $media = $this->renderMedia($settings, $title ?? ucfirst($type));

        $header = '';

        if ($media !== '' || ($title !== null && $title !== '')) {
            $header = '<div class="docs-callout-header">'
                .$media
                .($title !== null && $title !== ''
                    ? '<div class="docs-callout-title">'
                        .e($title)
                        .'</div>'
                    : '')
                .'</div>';
        }

        return '<aside class="docs-callout docs-callout-'
            .e($type)
            .'"'
            .$style
            .'>'
            .$header
            .'<div class="docs-callout-content">'
            .$innerHtml
            .'</div>'
            .'</aside>';
    }

    private function renderDetails(
        ?string $title,
        string $innerHtml,
    ): string {
        $settings = config('syntadox.blocks.details', []);

        $title = $title !== null && $title !== ''
            ? $title
            : ($settings['title'] ?? 'Details');

        $style = $this->styleVariables($settings);
        $media = $this->renderMedia($settings, $title);

        return '<details class="docs-details"'
            .$style
            .'>'
            .'<summary>'
            .$media
            .'<span>'
            .e($title)
            .'</span>'
            .'</summary>'
            .'<div class="docs-details-content">'
            .$innerHtml
            .'</div>'
            .'</details>';
    }

    private function renderSpace(): string
    {
        $height = (string) config('syntadox.blocks.space.height', '1rem');

        return '<div class="docs-space" aria-hidden="true" style="--docs-space-height:'
            .e($height)
            .'"></div>';
    }

    private function renderMedia(array $settings, string $alt): string
    {
        $image = trim((string) ($settings['image'] ?? ''));

        if ($image !== '') {
            return '<img class="docs-callout-image" src="'
                .e($image)
                .'" alt="'
                .e($alt)
                .'">';
        }

        $icon = trim((string) ($settings['icon'] ?? ''));

        if ($icon !== '') {
            return '<span class="docs-callout-icon" aria-hidden="true">'
                .e($icon)
                .'</span>';
        }

        return '';
    }

    private function styleVariables(array $settings): string
    {
        $map = [
            'background' => '--docs-callout-background',
            'border' => '--docs-callout-border',
            'text' => '--docs-callout-text',
            'title_color' => '--docs-callout-title',
        ];

        $variables = [];

        foreach ($map as $configKey => $cssVariable) {
            $value = trim((string) ($settings[$configKey] ?? ''));

            if ($value === '') {
                continue;
            }

            $variables[] = $cssVariable.':'.$value;
        }

        if ($variables === []) {
            return '';
        }

        return ' style="'.e(implode(';', $variables)).'"';
    }
}
