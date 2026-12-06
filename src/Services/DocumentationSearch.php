<?php

namespace Syntadox\Docs\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Syntadox\Docs\Contracts\DocumentationSearchDriver;
use Syntadox\Docs\Models\DocArea;
use Syntadox\Docs\Models\DocPageTranslation;
use Syntadox\Docs\Models\DocVersion;
use Syntadox\Docs\Search\DocumentationSearchPresenter;
use Syntadox\Docs\Search\DocumentationSearchQuery;
use Syntadox\Docs\Search\SqlSearchDriver;

class DocumentationSearch
{
    public function __construct(
        private DocumentationAccess $access,
        private DocumentationTranslationResolver $resolver,
        private DocumentationSearchPresenter $presenter,
        private SqlSearchDriver $sql,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function search(
        Request $request,
        DocArea $area,
        string $versionSlug,
        string $locale,
    ): array {
        $terms = $this->termsFor($request);

        if ($terms === null) {
            return [];
        }

        $versions = $this->versionsForSearch(
            $request,
            $area,
            $versionSlug,
            $request->boolean('draft'),
        );

        if ($versions->isEmpty()) {
            return [];
        }

        return $this->execute(
            $request,
            $area,
            $versionSlug,
            $locale,
            $terms,
            $request->boolean('draft'),
            $versions,
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function searchAll(Request $request, string $locale): array
    {
        $terms = $this->termsFor($request);

        if ($terms === null) {
            return [];
        }

        $versions = $this->versionsForGlobalSearch($request);

        if ($versions->isEmpty()) {
            return [];
        }

        return $this->execute(
            $request,
            null,
            '',
            $locale,
            $terms,
            false,
            $versions,
        );
    }

    /**
     * @return list<string>|null
     */
    private function termsFor(Request $request): ?array
    {
        $query = trim((string) $request->query('q', ''));

        if (mb_strlen($query) < (int) config('syntadox.search.min_length', 2)) {
            return null;
        }

        $terms = $this->presenter->terms($query);

        return $terms === [] ? null : $terms;
    }

    /**
     * @param  list<string>  $terms
     * @param  Collection<int, DocVersion>  $versions
     * @return list<array<string, mixed>>
     */
    private function execute(
        Request $request,
        ?DocArea $area,
        string $versionSlug,
        string $locale,
        array $terms,
        bool $draftView,
        Collection $versions,
    ): array {
        return $this->driver()->search(new DocumentationSearchQuery(
            area: $area,
            versionSlug: $versionSlug,
            locale: $locale,
            fallbackLocale: (string) config('syntadox.fallback_locale', 'en'),
            query: trim((string) $request->query('q', '')),
            terms: $terms,
            draftView: $draftView,
            versions: $versions,
            limit: max(1, min((int) config('syntadox.search.limit', 20), 50)),
            user: $request->user(),
            access: $this->access,
            resolver: $this->resolver,
        ));
    }

    public function sync(DocPageTranslation $translation): void
    {
        if ($translation->content === null) {
            $this->driver()->remove($translation);

            return;
        }

        $this->driver()->index($translation);
    }

    public function syncVersion(DocVersion $version): void
    {
        DocPageTranslation::query()
            ->whereHas(
                'page',
                fn ($builder) => $builder->where('version_id', $version->id)
            )
            ->orderBy('id')
            ->get()
            ->each(fn (DocPageTranslation $translation) => $this->sync($translation));
    }

    public function remove(DocPageTranslation $translation): void
    {
        $this->driver()->remove($translation);
    }

    /**
     * @return Collection<int, DocVersion>
     */
    private function versionsForSearch(
        Request $request,
        DocArea $area,
        string $versionSlug,
        bool $draftView,
    ): Collection {
        return DocVersion::query()
            ->where('slug', $versionSlug)
            ->whereHas(
                'areaProduct',
                fn ($builder) => $builder->where('area_id', $area->id)
            )
            ->with([
                'areaProduct.product',
                'areaProduct.area',
            ])
            ->get()
            ->filter(function (DocVersion $candidate) use ($draftView, $request) {
                if (! $draftView) {
                    return $candidate->is_public;
                }

                return $this->access->canViewDraftVersion(
                    $request->user(),
                    $candidate
                );
            })
            ->values();
    }

    /**
     * @return Collection<int, DocVersion>
     */
    private function versionsForGlobalSearch(Request $request): Collection
    {
        $areaIds = DocArea::query()
            ->orderBy('sort_order')
            ->pluck('id');

        if ($areaIds->isEmpty()) {
            return collect();
        }

        return DocVersion::query()
            ->where('is_current', true)
            ->where('is_public', true)
            ->whereHas(
                'areaProduct',
                fn ($builder) => $builder->whereIn('area_id', $areaIds),
            )
            ->with([
                'areaProduct.product',
                'areaProduct.area',
            ])
            ->get()
            ->values();
    }

    public function driver(): DocumentationSearchDriver
    {
        $driver = (string) config('syntadox.search.driver', 'sql');

        if ($driver === 'custom') {
            $class = config('syntadox.search.class');

            if (! is_string($class) || $class === '') {
                throw new InvalidArgumentException(
                    'Custom Syntadox search requires syntadox.search.class.'
                );
            }

            $instance = app($class);

            if (! $instance instanceof DocumentationSearchDriver) {
                throw new InvalidArgumentException(
                    "Search driver [{$class}] must implement DocumentationSearchDriver."
                );
            }

            return $instance;
        }

        $builtIn = [
            'sql' => $this->sql,
        ];

        if (! isset($builtIn[$driver])) {
            throw new InvalidArgumentException(
                "Unknown Syntadox search driver [{$driver}]."
            );
        }

        return $builtIn[$driver];
    }
}
