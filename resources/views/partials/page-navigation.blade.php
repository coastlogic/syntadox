<nav class="docs-page-navigation" aria-label="Documentation pages">
    <div class="docs-page-navigation-side docs-page-navigation-prev">
        @if($previousPage)
            <a href="{{ route('syntadox.show', [
                $area->slug,
                $product->slug,
                $version->slug,
                $locale,
                $previousPage['page']->key,
                ...(!empty($isDraftView) ? ['draft' => 1] : []),
            ]) }}">
                <span class="docs-page-navigation-direction">
                    ← {{ config('syntadox.page_navigation.previous_label', 'Previous') }}
                </span>
                @if(config('syntadox.page_navigation.show_page_title', true))
                    <strong>{{ $previousPage['translation']->title }}</strong>
                @endif
            </a>
        @endif
    </div>

    <div class="docs-page-navigation-side docs-page-navigation-next">
        @if($nextPage)
            <a href="{{ route('syntadox.show', [
                $area->slug,
                $product->slug,
                $version->slug,
                $locale,
                $nextPage['page']->key,
                ...(!empty($isDraftView) ? ['draft' => 1] : []),
            ]) }}">
                <span class="docs-page-navigation-direction">
                    {{ config('syntadox.page_navigation.next_label', 'Next') }} →
                </span>
                @if(config('syntadox.page_navigation.show_page_title', true))
                    <strong>{{ $nextPage['translation']->title }}</strong>
                @endif
            </a>
        @endif
    </div>
</nav>
