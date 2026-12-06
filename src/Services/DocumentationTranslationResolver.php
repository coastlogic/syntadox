<?php

namespace Syntadox\Docs\Services;

use Syntadox\Docs\Models\DocPage;
use Syntadox\Docs\Models\DocPageTranslation;

class DocumentationTranslationResolver
{
    public function resolve(DocPage $page, string $locale): ?DocPageTranslation
    {
        $page->loadMissing('translations');

        return $page->translations->firstWhere('locale', $locale)
            ?? $page->translations->firstWhere('locale', config('syntadox.fallback_locale', 'en'));
    }

    public function resolveForDraftView(
        DocPage $page,
        string $locale,
    ): ?array {
        $page->loadMissing('translations');

        $translation = $page->translations->firstWhere('locale', $locale)
            ?? $page->translations->firstWhere(
                'locale',
                config('syntadox.fallback_locale', 'en')
            );

        if (! $translation) {
            return null;
        }

        $usesDraft = $translation->draft_content !== null
            || $translation->draft_title !== null;

        $effective = clone $translation;

        if ($usesDraft) {
            $effective->title =
                $translation->draft_title ?? $translation->title;
            $effective->content =
                $translation->draft_content ?? $translation->content;
        }

        if ($effective->content === null) {
            return null;
        }

        return [
            'translation' => $effective,
            'source_translation' => $translation,
            'is_draft' => $usesDraft,
            'is_fallback' => $effective->locale !== $locale,
        ];
    }

    public function isFallback(DocPageTranslation $translation, string $requestedLocale): bool
    {
        return $translation->locale !== $requestedLocale;
    }
}
