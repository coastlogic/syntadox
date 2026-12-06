<?php

namespace Syntadox\Docs\Search;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Syntadox\Docs\Models\DocPage;
use Syntadox\Docs\Models\DocPageTranslation;
use Syntadox\Docs\Models\DocVersion;

class DocumentationSearchPresenter
{
    /**
     * @return list<string>
     */
    public function terms(string $query): array
    {
        $maxTerms = max(
            1,
            min((int) config('syntadox.search.max_terms', 8), 20)
        );

        $terms = preg_split('/\s+/u', trim($query)) ?: [];

        return collect($terms)
            ->map(fn (string $term) => trim($term))
            ->filter(fn (string $term) => mb_strlen($term) >= (int) config('syntadox.search.min_term_length', 2)
            )
            ->unique(fn (string $term) => Str::lower($term))
            ->take($maxTerms)
            ->values()
            ->all();
    }

    public function matchesAllTerms(DocPageTranslation $translation, array $terms): bool
    {
        $haystack = Str::lower(
            $translation->title."\n".$translation->content
        );

        foreach ($terms as $term) {
            if (! Str::contains($haystack, Str::lower($term))) {
                return false;
            }
        }

        return true;
    }

    public function score(DocPageTranslation $translation, array $terms): int
    {
        $title = Str::lower($translation->title);
        $content = Str::lower((string) $translation->content);

        $titleMatches = 0;
        $contentMatches = 0;

        foreach ($terms as $term) {
            $needle = Str::lower($term);

            if (Str::contains($title, $needle)) {
                $titleMatches++;

                continue;
            }

            if (Str::contains($content, $needle)) {
                $contentMatches++;
            }
        }

        return ($titleMatches * 30)
            + ($contentMatches * 10)
            + ($titleMatches === count($terms) ? 40 : 0);
    }

    public function snippet(DocPageTranslation $translation, string $query): string
    {
        $plain = DocumentationSearchDocument::plainText($translation->content);

        if ($plain === '') {
            return '';
        }

        $terms = $this->terms($query);
        $positions = collect($terms)
            ->map(fn (string $term) => mb_stripos($plain, $term))
            ->filter(fn ($position) => $position !== false);

        if ($positions->isEmpty()) {
            return Str::limit($plain, 180);
        }

        $position = (int) $positions->min();
        $start = max(0, $position - 70);
        $snippet = mb_substr($plain, $start, 180);

        return ($start > 0 ? '…' : '')
            .trim($snippet)
            .(($start + 180) < mb_strlen($plain) ? '…' : '');
    }

    /**
     * @return array<string, mixed>
     */
    public function result(
        DocPage $page,
        DocPageTranslation $translation,
        DocVersion $version,
        string $areaSlug,
        string $locale,
        string $query,
        bool $isFallback,
        bool $isDraft,
        ?string $areaName = null,
    ): array {
        $product = $version->areaProduct?->product;

        return [
            'area' => $areaName,
            'title' => $translation->title,
            'snippet' => $this->snippet($translation, $query),
            'product' => $product?->name,
            'product_slug' => $product?->slug,
            'version' => $version->name,
            'version_slug' => $version->slug,
            'locale' => $translation->locale,
            'is_fallback' => $isFallback,
            'is_draft' => $isDraft,
            'url' => route('syntadox.show', [
                $areaSlug,
                $product->slug,
                $version->slug,
                $locale,
                $page->key,
                ...($isDraft ? ['draft' => 1] : []),
            ]),
            'score' => $this->score($translation, $this->terms($query)),
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $results
     * @return list<array<string, mixed>>
     */
    public function ranked(Collection $results, int $limit): array
    {
        return $results
            ->filter()
            ->sortByDesc('score')
            ->take($limit)
            ->values()
            ->map(fn (array $result) => collect($result)->except('score')->all())
            ->all();
    }
}
