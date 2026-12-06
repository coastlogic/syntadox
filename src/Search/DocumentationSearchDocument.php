<?php

namespace Syntadox\Docs\Search;

use Syntadox\Docs\Models\DocPageTranslation;

class DocumentationSearchDocument
{
    /**
     * One searchable record per translation. Missing locales are not
     * duplicated from the fallback language.
     *
     * @return array<string, mixed>
     */
    public static function from(DocPageTranslation $translation): array
    {
        $translation->loadMissing([
            'page.version.areaProduct.area',
            'page.version.areaProduct.product',
        ]);

        $page = $translation->page;
        $version = $page?->version;
        $areaProduct = $version?->areaProduct;
        $area = $areaProduct?->area;
        $product = $areaProduct?->product;

        return [
            'id' => (string) $translation->getKey(),
            'page_id' => $translation->page_id,
            'page_key' => $page?->key,
            'title' => $translation->title,
            'content' => self::plainText($translation->content ?? ''),
            'locale' => $translation->locale,
            'area_slug' => $area?->slug,
            'product_slug' => $product?->slug,
            'product_name' => $product?->name,
            'version_slug' => $version?->slug,
            'version_name' => $version?->name,
            'is_public' => (bool) ($version?->is_public),
        ];
    }

    public static function plainText(?string $markdown): string
    {
        $plain = preg_replace('/[`#>*_\[\]():|]+/u', ' ', $markdown ?? '')
            ?? ($markdown ?? '');

        return trim(preg_replace('/\s+/u', ' ', $plain) ?? $plain);
    }
}
