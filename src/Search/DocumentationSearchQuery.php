<?php

namespace Syntadox\Docs\Search;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;
use Syntadox\Docs\Models\DocArea;
use Syntadox\Docs\Models\DocVersion;
use Syntadox\Docs\Services\DocumentationAccess;
use Syntadox\Docs\Services\DocumentationTranslationResolver;

class DocumentationSearchQuery
{
    /**
     * @param  Collection<int, DocVersion>  $versions
     * @param  list<string>  $terms
     */
    public function __construct(
        public ?DocArea $area,
        public string $versionSlug,
        public string $locale,
        public string $fallbackLocale,
        public string $query,
        public array $terms,
        public bool $draftView,
        public Collection $versions,
        public int $limit,
        public ?Authenticatable $user,
        public DocumentationAccess $access,
        public DocumentationTranslationResolver $resolver,
    ) {}

    public function areaFor(DocVersion $version): ?DocArea
    {
        return $version->areaProduct?->area ?? $this->area;
    }
}
