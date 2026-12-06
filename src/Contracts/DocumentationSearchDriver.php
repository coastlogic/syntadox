<?php

namespace Syntadox\Docs\Contracts;

use Syntadox\Docs\Models\DocPageTranslation;
use Syntadox\Docs\Search\DocumentationSearchQuery;

interface DocumentationSearchDriver
{
    /**
     * @return list<array<string, mixed>>
     */
    public function search(DocumentationSearchQuery $query): array;

    public function index(DocPageTranslation $translation): void;

    public function remove(DocPageTranslation $translation): void;
}
