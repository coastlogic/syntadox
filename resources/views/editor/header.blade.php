@php
    $canEdit = $canEdit ?? app(
        \Syntadox\Docs\Services\DocumentationAccess::class
    )->canEdit(request()->user());
    $canManageUsers = $canManageUsers ?? app(
        \Syntadox\Docs\Services\DocumentationAuth::class
    )->managesUsers();
@endphp

<header
    class="docs-header docs-editor-header"
    data-docs-sticky-header
    role="banner"
>
    @include('syntadox::partials.brand', [
        'brandHref' => route('syntadox.editor.edit', [
            $area->slug,
            $product->slug,
            $version->slug,
            $locale,
            $page->key,
        ]),
        'brandBadge' => __('syntadox::ui.editor'),
    ])

    <nav
        class="docs-header-context"
        aria-label="{{ __('syntadox::ui.editor_context') }}"
    >
        @include(config(
            'syntadox.views.editor_product_switcher',
            'syntadox::editor.product-switcher'
        ))

        <span class="docs-header-context-separator" aria-hidden="true">/</span>

        @include(config(
            'syntadox.views.editor_version_switcher',
            'syntadox::editor.version-switcher'
        ))
    </nav>

    <div class="docs-header-right">
        @include(config(
            'syntadox.views.editor_language_switcher',
            'syntadox::editor.language-switcher'
        ))

        <button
            class="docs-header-action docs-header-action-secondary"
            type="button"
            data-docs-open-dialog="docs-new-page-dialog"
        >
            {{ __('syntadox::ui.new_page') }}
        </button>

        <details class="docs-header-menu">
            <summary class="docs-header-menu-trigger">
                <span>{{ __('syntadox::ui.page') }}</span>
                <span class="docs-header-menu-chevron" aria-hidden="true">⌄</span>
            </summary>

            <div
                class="docs-header-menu-panel docs-header-menu-panel-right"
                role="menu"
            >
                <button
                    class="docs-header-menu-item"
                    type="button"
                    role="menuitem"
                    data-docs-open-dialog="docs-move-page-dialog"
                >
                    {{ __('syntadox::ui.move_page') }}
                </button>

                <button
                    class="docs-header-menu-item"
                    type="button"
                    role="menuitem"
                    data-docs-open-dialog="docs-page-key-dialog"
                >
                    {{ __('syntadox::ui.change_url_key') }}
                </button>

                <form
                    method="post"
                    action="{{ route('syntadox.editor.pages.listing.update', [
                        $area->slug,
                        $product->slug,
                        $version->slug,
                        $locale,
                        $page->key,
                    ]) }}"
                    class="docs-header-form-block"
                >
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="is_listed" value="{{ $page->is_listed ? 0 : 1 }}">

                    <button class="docs-header-menu-item" type="submit" role="menuitem">
                        {{ $page->is_listed ? __('syntadox::ui.hide_in_navigation') : __('syntadox::ui.show_in_navigation') }}
                    </button>
                </form>

                <form
                    method="post"
                    action="{{ route('syntadox.editor.pages.destroy', [
                        $area->slug,
                        $product->slug,
                        $version->slug,
                        $locale,
                        $page->key,
                    ]) }}"
                    class="docs-header-form-block"
                    data-confirm-message="{{ __('syntadox::ui.delete_page_confirm') }}"
                >
                    @csrf
                    @method('DELETE')

                    <button
                        class="docs-header-menu-item is-danger"
                        type="submit"
                        role="menuitem"
                    >
                        {{ __('syntadox::ui.delete_page') }}
                    </button>
                </form>
            </div>
        </details>

        @if($canManageUsers)
            <a
                class="docs-header-action docs-header-action-secondary"
                href="{{ route('syntadox.users.index') }}"
            >
                {{ __('syntadox::ui.users') }}
            </a>
        @endif

        @if($versionHasDrafts && $canViewDraftVersion)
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
                {{ __('syntadox::ui.draft') }}
            </a>
        @endif

        <a
            class="docs-header-action docs-header-action-primary"
            href="{{ route('syntadox.show', [
                $area->slug,
                $product->slug,
                $version->slug,
                $locale,
                $page->key,
            ]) }}"
        >
            {{ __('syntadox::ui.public_page') }}
        </a>

        @include('syntadox::partials.account-actions')
    </div>
</header>
