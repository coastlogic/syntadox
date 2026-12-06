<!doctype html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Preview: {{ $translation->title }} – {{ $product->name }}</title>
    <link rel="stylesheet" href="{{ route('syntadox.assets.css', ['asset' => 'docs.css']) }}">
    @include('syntadox::partials.favicon')
    @include('syntadox::partials.branding-variables')
    <style>
        :root {
            --docs-content-max-width: {{ syntadox_value('syntadox.content.max_width', '1100px') }};
            --docs-nav-width: {{ syntadox_value('syntadox.navigation.width', '320px') }};
            --docs-toc-width: {{ syntadox_value('syntadox.toc.width', '260px') }};
        }
    </style>
</head>
<body>
<header class="docs-header">
    <span class="docs-preview-label">
        Draft preview
    </span>
    <span>{{ $product->name }} · {{ $area->name }} · {{ $version->name }} · {{ strtoupper($locale) }}</span>
    <span id="docs-live-preview-status">
        Preview
    </span>
</header>

<div class="docs-layout">
    <aside class="docs-sidebar-left">
        @include('syntadox::editor._navigation', ['items' => $navigation])
    </aside>

    <main class="docs-main">
        @if($isFallback)
            <div class="docs-fallback">
                This translation does not exist yet. Showing the {{ strtoupper($translation->locale) }} fallback.
            </div>
        @endif

        <h1 id="docs-live-preview-title">{{ $translation->title }}</h1>
        <article id="docs-live-preview-content" class="docs-article">{!! $documentHtml !!}</article>
    </main>

    <aside class="docs-sidebar-right">
        <div id="docs-live-preview-toc">
            @if(count($toc))
                <nav class="docs-toc" aria-label="{{ __('syntadox::public.on_this_page', [], $locale) }}">
                    <strong>{{ __('syntadox::public.on_this_page', [], $locale) }}</strong>
                    @foreach($toc as $item)
                        <a class="level-{{ $item['level'] }}" href="#{{ $item['anchor'] }}">{{ $item['title'] }}</a>
                    @endforeach
                </nav>
            @endif
        </div>
    </aside>
</div>

</body>
</html>
