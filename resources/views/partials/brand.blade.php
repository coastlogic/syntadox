@php
    $brandName = trim((string) config('syntadox.branding.name', 'Documentation'));
    $brandLabel = $brandName !== ''
        ? $brandName
        : (string) config('syntadox.branding.logo_alt', 'Documentation');
@endphp

<div class="docs-header-brand">
    <a
        class="docs-brand-link"
        href="{{ $brandHref }}"
        aria-label="{{ $brandLabel }}"
    >
        @if(config('syntadox.branding.logo'))
            <img
                class="docs-brand-logo"
                src="{{ config('syntadox.branding.logo') }}"
                alt="{{ config(
                    'syntadox.branding.logo_alt',
                    $brandLabel
                ) }}"
            >
        @else
            <span class="docs-brand-mark" aria-hidden="true">
                {{ mb_strtoupper(mb_substr($brandName !== '' ? $brandName : $brandLabel, 0, 1)) }}
            </span>
        @endif

        @if($brandName !== '')
            <span class="docs-brand-name">
                {{ $brandName }}
            </span>
        @endif
    </a>

    @isset($brandBadge)
        <span class="docs-header-badge">{{ $brandBadge }}</span>
    @endisset
</div>
