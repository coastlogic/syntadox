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
            <a
                role="menuitem"
                @class([
                    'docs-header-menu-item',
                    'is-active' => $item->id === $version->id,
                ])
                href="{{ route('syntadox.version', [
                    $area->slug,
                    $product->slug,
                    $item->slug,
                    $locale,
                    ...(!empty($isDraftView) ? ['draft' => 1] : []),
                ]) }}"
            >
                {{ config('syntadox.header.version_prefix', 'Version') }}
                {{ $item->name }}
            </a>
        @endforeach
    </div>
</details>
