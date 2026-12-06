<header
    class="docs-header"
    data-docs-sticky-header
    role="banner"
>
    @include('syntadox::partials.brand', [
        'brandHref' => route('syntadox.area', [
            $area->slug,
            $locale,
        ]),
    ])

    <button
        class="docs-mobile-nav-toggle"
        type="button"
        data-docs-nav-toggle
        aria-controls="docs-navigation"
        aria-expanded="false"
        aria-label="Open navigation"
    >
        <span aria-hidden="true">☰</span>
        <span class="docs-mobile-nav-label">Menu</span>
    </button>

    <nav
        class="docs-header-context"
        aria-label="Documentation context"
    >
        @php
            $headerSwitcherVisible = static function (string $key, $items): bool {
                $value = config('syntadox.header.'.$key, true);

                if (is_string($value) && strcasecmp($value, 'auto') === 0) {
                    return collect($items)->count() > 1;
                }

                return filter_var($value, FILTER_VALIDATE_BOOLEAN);
            };

            $showPublicVersion = $headerSwitcherVisible('show_version', $versions ?? []);
            $showSearchScope = filter_var(config('syntadox.search.show_scope', true), FILTER_VALIDATE_BOOLEAN)
                && collect($areas ?? [])->count() > 1;
        @endphp

        @include(config(
            'syntadox.views.product_switcher',
            'syntadox::partials.product-switcher'
        ))

        @if($showPublicVersion)
            <span class="docs-header-context-separator" aria-hidden="true">/</span>

            @include(config(
                'syntadox.views.version_switcher',
                'syntadox::partials.version-switcher'
            ))
        @endif
    </nav>

    <div class="docs-header-right">
        @if(config('syntadox.search.enabled', true))
            <div
                class="docs-search"
                data-docs-search
                data-search-url="{{ route('syntadox.search', [
                    $area->slug,
                    $version->slug,
                    $locale,
                    ...(!empty($isDraftView) ? ['draft' => 1] : []),
                ]) }}"
                @if($showSearchScope)
                    data-search-url-area="{{ route('syntadox.search', [
                        $area->slug,
                        $version->slug,
                        $locale,
                        ...(!empty($isDraftView) ? ['draft' => 1] : []),
                    ]) }}"
                    data-search-url-all="{{ route('syntadox.search.all', [$locale]) }}"
                @endif
            >
                @if($showSearchScope)
                    <div
                        class="docs-search-scope"
                        role="radiogroup"
                        aria-label="{{ __('syntadox::public.search_scope', [], $locale) }}"
                    >
                        <label class="docs-search-scope-option">
                            <input
                                type="radio"
                                name="docs-search-scope"
                                value="area"
                                checked
                                data-docs-search-scope
                            >
                            <span>{{ __('syntadox::public.search_scope_area', [], $locale) }}</span>
                        </label>
                        <label class="docs-search-scope-option">
                            <input
                                type="radio"
                                name="docs-search-scope"
                                value="all"
                                data-docs-search-scope
                            >
                            <span>{{ __('syntadox::public.search_scope_all', [], $locale) }}</span>
                        </label>
                    </div>
                @endif

                <div class="docs-search-field">
                    <label
                        class="docs-visually-hidden"
                        for="docs-search-input"
                    >
                        {{ config(
                            'syntadox.search.aria_label',
                            'Search documentation'
                        ) }}
                    </label>

                    <span class="docs-search-icon" aria-hidden="true"></span>

                    <input
                        id="docs-search-input"
                        class="docs-search-input"
                        type="search"
                        placeholder="{{ config(
                            'syntadox.search.placeholder',
                            'Search documentation…'
                        ) }}"
                        autocomplete="off"
                        aria-label="{{ config(
                            'syntadox.search.aria_label',
                            'Search documentation'
                        ) }}"
                        data-docs-search-input
                    >

                    <div
                        class="docs-search-results"
                        data-docs-search-results
                        role="region"
                        aria-live="polite"
                        aria-label="Search results"
                        hidden
                    ></div>
                </div>
            </div>
        @endif

        @include(config(
            'syntadox.views.language_switcher',
            'syntadox::partials.language-switcher'
        ))

        @if(!empty($versionHasDrafts) && !empty($canViewDraftVersion))
            @if(!empty($isDraftView))
                <a
                    class="docs-header-action docs-header-action-secondary"
                    href="{{ route('syntadox.show', [
                        $area->slug,
                        $product->slug,
                        $version->slug,
                        $locale,
                        $page->key,
                    ]) }}"
                >
                    Published
                </a>
            @else
                <a
                    class="docs-header-action docs-header-action-secondary"
                    href="{{ route('syntadox.show', [
                        $area->slug,
                        $product->slug,
                        $version->slug,
                        $locale,
                        $page->key,
                        'draft' => 1,
                    ]) }}"
                >
                    Draft
                </a>
            @endif
        @endif

        @if(!empty($canEdit) && !empty($canManageUsers))
            <a
                class="docs-header-action docs-header-action-secondary"
                href="{{ route('syntadox.users.index') }}"
            >
                {{ __('syntadox::ui.users') }}
            </a>
        @endif

        @if($canEdit)
            <a
                class="docs-header-action docs-header-action-primary"
                href="{{ route('syntadox.editor.edit', [
                    $area->slug,
                    $product->slug,
                    $version->slug,
                    $locale,
                    $page->key,
                ]) }}"
            >
                Edit page
            </a>
        @endif

        @include('syntadox::partials.account-actions')
    </div>
</header>
