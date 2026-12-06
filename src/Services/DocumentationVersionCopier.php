<?php

namespace Syntadox\Docs\Services;

use RuntimeException;
use Syntadox\Docs\Models\DocPage;
use Syntadox\Docs\Models\DocPageTranslation;
use Syntadox\Docs\Models\DocVersion;

class DocumentationVersionCopier
{
    public function copyPages(DocVersion $source, DocVersion $target): DocPage
    {
        $source->loadMissing([
            'pages.translations',
            'areaProduct.area',
            'areaProduct.product',
        ]);

        $pages = $source->pages
            ->sortBy([
                ['sort_order', 'asc'],
                ['id', 'asc'],
            ])
            ->values();

        if ($pages->isEmpty()) {
            throw new RuntimeException('The source version has no pages to copy.');
        }

        $areaSlug = $source->areaProduct?->area?->slug;
        $productSlug = $source->areaProduct?->product?->slug;
        $idMap = [];
        $remaining = $pages->keyBy('id');

        while ($remaining->isNotEmpty()) {
            $progress = false;

            foreach ($remaining as $page) {
                if ($page->parent_id !== null && ! isset($idMap[$page->parent_id])) {
                    continue;
                }

                $copy = DocPage::create([
                    'version_id' => $target->id,
                    'parent_id' => $page->parent_id === null
                        ? null
                        : $idMap[$page->parent_id],
                    'key' => $page->key,
                    'sort_order' => $page->sort_order,
                    'is_listed' => $page->is_listed,
                ]);

                foreach ($page->translations as $translation) {
                    DocPageTranslation::create([
                        'page_id' => $copy->id,
                        'locale' => $translation->locale,
                        'title' => $translation->title,
                        'draft_title' => $translation->draft_title,
                        'content' => $this->rewriteVersionLinks(
                            $translation->content,
                            $areaSlug,
                            $productSlug,
                            $source->slug,
                            $target->slug,
                        ),
                        'draft_content' => $this->rewriteVersionLinks(
                            $translation->draft_content,
                            $areaSlug,
                            $productSlug,
                            $source->slug,
                            $target->slug,
                        ),
                        'status' => $translation->status,
                    ]);
                }

                $idMap[$page->id] = $copy->id;
                $remaining->forget($page->id);
                $progress = true;
            }

            if (! $progress) {
                throw new RuntimeException('The source version page tree could not be copied.');
            }
        }

        $first = $target->pages()
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->first();

        if (! $first) {
            throw new RuntimeException('The copied version has no pages.');
        }

        return $first;
    }

    private function rewriteVersionLinks(
        ?string $content,
        ?string $areaSlug,
        ?string $productSlug,
        string $fromSlug,
        string $toSlug,
    ): ?string {
        if ($content === null || $content === '' || $areaSlug === null || $productSlug === null) {
            return $content;
        }

        return str_replace(
            '/'.$areaSlug.'/'.$productSlug.'/'.$fromSlug.'/',
            '/'.$areaSlug.'/'.$productSlug.'/'.$toSlug.'/',
            $content,
        );
    }
}
