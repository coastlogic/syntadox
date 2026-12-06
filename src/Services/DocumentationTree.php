<?php

namespace Syntadox\Docs\Services;

use Illuminate\Support\Collection;
use Syntadox\Docs\Models\DocPage;
use Syntadox\Docs\Models\DocVersion;

class DocumentationTree
{
    public function __construct(
        private readonly DocumentationTranslationResolver $translations,
    ) {}

    public function forVersion(
        DocVersion $version,
        string $locale,
        bool $includeHidden = false,
        bool $draftView = false,
    ): Collection {
        $query = DocPage::query()
            ->where('version_id', $version->id)
            ->with('translations')
            ->orderBy('sort_order');

        if (! $includeHidden) {
            $query->where('is_listed', true);
        }

        $pages = $query->get();

        return $this->buildLevel(
            $pages,
            null,
            $locale,
            $draftView
        );
    }

    private function buildLevel(
        Collection $pages,
        ?int $parentId,
        string $locale,
        bool $draftView = false,
    ): Collection {
        return $pages
            ->where('parent_id', $parentId)
            ->sortBy('sort_order')
            ->values()
            ->map(function (DocPage $page) use (
                $pages,
                $locale,
                $draftView
            ) {
                if ($draftView) {
                    $resolved =
                        $this->translations->resolveForDraftView(
                            $page,
                            $locale
                        );

                    if (! $resolved) {
                        return null;
                    }

                    return [
                        'page' => $page,
                        'translation' => $resolved['translation'],
                        'is_fallback' => $resolved['is_fallback'],
                        'is_draft' => $resolved['is_draft'],
                        'children' => $this->buildLevel(
                            $pages,
                            $page->id,
                            $locale,
                            true
                        ),
                    ];
                }

                $translation =
                    $this->translations->resolve($page, $locale);

                if (! $translation) {
                    return null;
                }

                return [
                    'page' => $page,
                    'translation' => $translation,
                    'is_fallback' => $this->translations->isFallback(
                        $translation,
                        $locale
                    ),
                    'is_draft' => false,
                    'children' => $this->buildLevel(
                        $pages,
                        $page->id,
                        $locale,
                        false
                    ),
                ];
            })
            ->filter()
            ->values();
    }
}
