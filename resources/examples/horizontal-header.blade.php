<header class="docs-header docs-header-custom">
    <nav>
        @foreach($areas as $item)
            <a href="{{ route('syntadox.area', [$item->slug, $locale]) }}">
                {{ $item->name }}
            </a>
        @endforeach
    </nav>

    <nav>
        @foreach($products as $item)
            <a
                href="{{ route('syntadox.product', [$area->slug, $item->slug, $locale]) }}"
                @class(['active' => $item->id === $product->id])
            >
                {{ $item->name }}
            </a>
        @endforeach
    </nav>

    <span>{{ $version->name }}</span>

    <nav>
        @foreach(config('syntadox.locales') as $code => $label)
            <a
                href="{{ route('syntadox.show', [$area->slug, $product->slug, $version->slug, $code, $page->key]) }}"
                @class(['active' => $code === $locale])
            >
                {{ strtoupper($code) }}
            </a>
        @endforeach
    </nav>
</header>
