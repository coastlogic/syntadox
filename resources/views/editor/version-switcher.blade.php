<details class="docs-header-menu">
    <summary class="docs-header-menu-trigger">
        <span>
            {{ config('syntadox.header.version_prefix', 'Version') }}
            {{ $version->name }}
        </span>
        <span class="docs-header-menu-chevron" aria-hidden="true">⌄</span>
    </summary>

    <div class="docs-header-menu-panel" role="menu">
        @foreach($versions as $item)
            @php
                $targetPage = $item->id === $version->id
                    ? $page
                    : $item->pages()
                        ->whereNull('parent_id')
                        ->orderBy('sort_order')
                        ->first();
            @endphp

            @if($targetPage)
                <a
                    role="menuitem"
                    @class([
                        'docs-header-menu-item',
                        'is-active' => $item->id === $version->id,
                    ])
                    href="{{ route('syntadox.editor.edit', [
                        $area->slug,
                        $product->slug,
                        $item->slug,
                        $locale,
                        $targetPage->key,
                    ]) }}"
                >
                    {{ config('syntadox.header.version_prefix', 'Version') }}
                    {{ $item->name }}{{ $item->is_public ? '' : ' ('.__('syntadox::ui.private').')' }}
                </a>
            @endif
        @endforeach

        @if(!empty($canEdit))
            <div class="docs-header-menu-separator" role="separator"></div>

            <button
                class="docs-header-menu-item"
                type="button"
                role="menuitem"
                data-docs-open-dialog="docs-structure-settings-dialog"
            >
                {{ __('syntadox::ui.rename_version') }}
            </button>

            <button
                class="docs-header-menu-item"
                type="button"
                role="menuitem"
                data-docs-open-dialog="docs-new-version-dialog"
            >
                {{ __('syntadox::ui.new_version') }}
            </button>
        @endif
    </div>
</details>
