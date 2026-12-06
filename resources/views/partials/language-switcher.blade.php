@php
    $localeLabel = config('syntadox.locales.' . $locale, strtoupper($locale));
@endphp

<details class="docs-header-menu docs-header-language-menu">
    <summary class="docs-header-menu-trigger">
        <span>{{ $localeLabel }}</span>
        <span class="docs-header-menu-chevron" aria-hidden="true">⌄</span>
    </summary>

    <div class="docs-header-menu-panel docs-header-menu-panel-right" role="menu">
        @foreach(config('syntadox.locales') as $code => $label)
            <a
                role="menuitem"
                @class([
                    'docs-header-menu-item',
                    'is-active' => $code === $locale,
                ])
                href="{{ route('syntadox.show', [
                    $area->slug,
                    $product->slug,
                    $version->slug,
                    $code,
                    $page->key,
                    ...(!empty($isDraftView) ? ['draft' => 1] : []),
                ]) }}"
            >
                {{ $label }}
            </a>
        @endforeach
    </div>
</details>
