<ul class="docs-tree docs-tree-draggable">
    @foreach($items as $item)
        <li
            class="docs-tree-item"
            draggable="true"
            data-page-id="{{ $item['page']->id }}"
            data-parent-id="{{ $item['page']->parent_id ?? '' }}"
            data-position="{{ $item['page']->sort_order }}"
            data-move-url="{{ route('syntadox.editor.pages.structure.update', [$area->slug, $product->slug, $version->slug, $locale, $item['page']->key]) }}"
        >
            <a
                href="{{ route('syntadox.editor.edit', [$area->slug, $product->slug, $version->slug, $locale, $item['page']->key]) }}"
                @class(['active' => $item['page']->id === $page->id])
            >
                {{ $item['translation']->title }}

                @if(!$item['page']->is_listed)
                    <small class="docs-hidden-badge">{{ __('syntadox::ui.hidden') }}</small>
                @endif

                @if($item['is_fallback'])
                    <small>{{ strtoupper($item['translation']->locale) }}</small>
                @endif
            </a>

            @if($item['children']->isNotEmpty())
                @include('syntadox::editor._navigation', ['items' => $item['children']])
            @endif
        </li>
    @endforeach
</ul>
