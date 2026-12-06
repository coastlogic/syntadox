<?php

namespace Syntadox\Docs\Search;

use Illuminate\Support\Collection;
use Syntadox\Docs\Contracts\DocumentationSearchDriver;
use Syntadox\Docs\Models\DocPage;
use Syntadox\Docs\Models\DocPageTranslation;

class SqlSearchDriver implements DocumentationSearchDriver
{
    public function __construct(private DocumentationSearchPresenter $presenter) {}

    public function search(DocumentationSearchQuery $query): array
    {
        $versionIds = $query->versions->pluck('id');
        $versionById = $query->versions->keyBy('id');

        if ($query->draftView) {
            $pages = DocPage::query()
                ->whereIn('version_id', $versionIds)
                ->with(['translations' => function ($builder) use ($query) {
                    $builder->whereIn(
                        'locale',
                        array_values(array_unique([
                            $query->locale,
                            $query->fallbackLocale,
                        ]))
                    );
                }])
                ->get();

            $results = $pages->map(function (DocPage $page) use ($query, $versionById) {
                $resolved = $query->resolver->resolveForDraftView(
                    $page,
                    $query->locale
                );

                if (! $resolved) {
                    return null;
                }

                $translation = $resolved['translation'];

                if (! $this->presenter->matchesAllTerms($translation, $query->terms)) {
                    return null;
                }

                $versionModel = $versionById->get($page->version_id);
                $area = $versionModel ? $query->areaFor($versionModel) : null;
                $product = $versionModel?->areaProduct?->product;

                if (! $versionModel || ! $product || ! $area) {
                    return null;
                }

                return $this->presenter->result(
                    $page,
                    $translation,
                    $versionModel,
                    $area->slug,
                    $query->locale,
                    $query->query,
                    (bool) $resolved['is_fallback'],
                    (bool) $resolved['is_draft'],
                    $area->name,
                );
            });

            return $this->presenter->ranked($results, $query->limit);
        }

        $pages = DocPage::query()
            ->whereIn('version_id', $versionIds)
            ->whereHas('translations', function ($builder) use ($query) {
                $builder
                    ->whereNotNull('content')
                    ->whereIn('locale', array_values(array_unique([
                        $query->locale,
                        $query->fallbackLocale,
                    ])))
                    ->where(function ($translationMatch) use ($query) {
                        foreach ($query->terms as $term) {
                            $translationMatch->where(function ($termMatch) use ($term) {
                                $like = '%'.$term.'%';

                                $termMatch
                                    ->where('title', 'like', $like)
                                    ->orWhere('content', 'like', $like);
                            });
                        }
                    });
            })
            ->with(['translations' => function ($builder) use ($query) {
                $builder
                    ->whereNotNull('content')
                    ->whereIn('locale', array_values(array_unique([
                        $query->locale,
                        $query->fallbackLocale,
                    ])));
            }])
            ->get();

        $results = $pages->map(function (DocPage $page) use ($query, $versionById) {
            $translation = $this->bestMatchingTranslation(
                $page->translations,
                $query,
            );

            if (! $translation) {
                return null;
            }

            $versionModel = $versionById->get($page->version_id);
            $area = $versionModel ? $query->areaFor($versionModel) : null;
            $product = $versionModel?->areaProduct?->product;

            if (! $versionModel || ! $product || ! $area) {
                return null;
            }

            return $this->presenter->result(
                $page,
                $translation,
                $versionModel,
                $area->slug,
                $query->locale,
                $query->query,
                $translation->locale !== $query->locale,
                false,
                $area->name,
            );
        });

        return $this->presenter->ranked($results, $query->limit);
    }

    public function index(DocPageTranslation $translation): void
    {
        // SQL search reads live database rows. Nothing to push.
    }

    public function remove(DocPageTranslation $translation): void
    {
        // SQL search reads live database rows. Nothing to delete.
    }

    private function bestMatchingTranslation(
        Collection $translations,
        DocumentationSearchQuery $query,
    ): ?DocPageTranslation {
        $current = $translations->firstWhere('locale', $query->locale);

        if ($current && $this->presenter->matchesAllTerms($current, $query->terms)) {
            return $current;
        }

        if ($query->fallbackLocale === $query->locale) {
            return null;
        }

        $fallback = $translations->firstWhere('locale', $query->fallbackLocale);

        return $fallback && $this->presenter->matchesAllTerms($fallback, $query->terms)
            ? $fallback
            : null;
    }
}
