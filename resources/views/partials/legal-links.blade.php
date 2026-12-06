@php
    $legalLinks = collect(config('syntadox.legal_links', []))
        ->filter(fn ($url) => is_string($url) && trim($url) !== '');
@endphp
@if($legalLinks->isNotEmpty())
    <nav class="docs-footer-legal" aria-label="{{ __('syntadox::ui.legal_links.nav') }}">
        @foreach($legalLinks as $key => $url)
            @php
                $labelKey = 'syntadox::ui.legal_links.'.$key;
                $label = \Illuminate\Support\Facades\Lang::has($labelKey) ? __($labelKey) : \Illuminate\Support\Str::headline((string) $key);
            @endphp
            <a href="{{ $url }}">{{ $label }}</a>
        @endforeach
    </nav>
@endif
