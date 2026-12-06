<?php

namespace Syntadox\Docs\Services;

use League\CommonMark\GithubFlavoredMarkdownConverter;

class MarkdownRenderer
{
    public function __construct(
        private readonly GithubFlavoredMarkdownConverter $converter = new GithubFlavoredMarkdownConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ])
    ) {}

    public function render(?string $markdown): string
    {
        return (string) $this->converter->convert($markdown ?? '');
    }
}
