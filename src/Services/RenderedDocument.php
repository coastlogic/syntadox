<?php

namespace Syntadox\Docs\Services;

final class RenderedDocument
{
    public function __construct(
        public readonly string $html,
        public readonly array $toc,
    ) {}
}
