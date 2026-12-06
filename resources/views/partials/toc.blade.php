@php
    $onThisPage = __('syntadox::public.on_this_page', [], $locale);
@endphp
@if(count($toc))
    <nav class="docs-toc" aria-label="{{ $onThisPage }}">
        <strong>{{ $onThisPage }}</strong>

        @foreach($toc as $item)
            <a
                class="level-{{ $item['level'] }}"
                href="#{{ $item['anchor'] }}"
                data-docs-toc-link
            >
                {{ $item['title'] }}
            </a>
        @endforeach
    </nav>
@endif
