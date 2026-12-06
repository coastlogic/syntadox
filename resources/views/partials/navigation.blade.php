@php
    $depth = $depth ?? 0;
    $collapsible = (bool) config(
        'syntadox.navigation.collapsible',
        true
    );
    $collapsibleDepth = (int) config(
        'syntadox.navigation.collapsible_depth',
        0
    );
@endphp

<ul class="docs-tree" role="list">
    @foreach($items as $item)
        @php
            $hasChildren = $item['children']->isNotEmpty();
            $isCollapsibleGroup =
                $collapsible
                && $hasChildren
                && $depth === $collapsibleDepth;
        @endphp

        <li
            @class([
                'docs-tree-item',
                'docs-tree-group' => $isCollapsibleGroup,
            ])
            @if($isCollapsibleGroup)
                data-docs-nav-group
                data-docs-nav-group-key="{{ $item['page']->key }}"
            @endif
        >
            <div class="docs-tree-row">
                <a
                    @class([
                        'docs-tree-link',
                        'active' => $item['page']->id === $page->id,
                    ])
                    href="{{ route('syntadox.show', [
                        $area->slug,
                        $product->slug,
                        $version->slug,
                        $locale,
                        $item['page']->key,
                        ...(!empty($isDraftView) ? ['draft' => 1] : []),
                    ]) }}"
                    @if($item['page']->id === $page->id)
                        aria-current="page"
                    @endif
                >
                    <span class="docs-tree-link-title">
                        {{ $item['translation']->title }}
                    </span>

                    @if($item['is_fallback'])
                        <small>
                            {{ strtoupper($item['translation']->locale) }}
                        </small>
                    @endif

                    @if(!empty($item['is_draft']))
                        <small class="docs-nav-draft-badge">
                            Draft
                        </small>
                    @endif
                </a>

                @if($isCollapsibleGroup)
                    <button
                        class="docs-tree-toggle"
                        type="button"
                        data-docs-nav-toggle-group
                        aria-expanded="true"
                        aria-label="Collapse {{ $item['translation']->title }}"
                    >
                        <span aria-hidden="true">›</span>
                    </button>
                @endif
            </div>

            @if($hasChildren)
                <div
                    @class([
                        'docs-tree-children',
                        'is-collapsible' => $isCollapsibleGroup,
                    ])
                    @if($isCollapsibleGroup)
                        data-docs-nav-children
                    @endif
                >
                    @if($isCollapsibleGroup)
                        <div class="docs-tree-children-inner">
                    @endif
                    @include(
                        config(
                            'syntadox.views.navigation',
                            'syntadox::partials.navigation'
                        ),
                        [
                            'items' => $item['children'],
                            'depth' => $depth + 1,
                        ]
                    )
                    @if($isCollapsibleGroup)
                        </div>
                    @endif
                </div>
            @endif
        </li>
    @endforeach
</ul>
