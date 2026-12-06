<!doctype html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $translation->title }} – {{ $product->name }}</title>
    <meta
        name="description"
        content="{{ \Illuminate\Support\Str::limit(
            trim(strip_tags($documentHtml)),
            160,
            ''
        ) }}"
    >
    @if(!empty($isDraftView))
        <meta name="robots" content="noindex,nofollow,noarchive">
    @else
        <link
            rel="canonical"
            href="{{ route('syntadox.show', [
                $area->slug,
                $product->slug,
                $version->slug,
                $locale,
                $page->key,
            ]) }}"
        >
    @endif
    <link rel="stylesheet" href="{{ route('syntadox.assets.css', ['asset' => 'docs.css']) }}">
    @include('syntadox::partials.favicon')

    @include('syntadox::partials.branding-variables')
    <style>
        :root {
            --docs-content-max-width: {{ syntadox_value('syntadox.content.max_width', '1100px') }};
            --docs-nav-width: {{ syntadox_value('syntadox.navigation.width', '320px') }};
            --docs-nav-collapse-duration: {{ (int) syntadox_value('syntadox.navigation.animation_ms', 180) }}ms;
            --docs-toc-width: {{ syntadox_value('syntadox.toc.width', '260px') }};

            --docs-nav-active-background: {{ syntadox_value('syntadox.navigation.active.background', '#e8f3fc') }};
            --docs-nav-active-text: {{ syntadox_value('syntadox.navigation.active.text', '#005a9e') }};
            --docs-nav-active-font-weight: {{ syntadox_value('syntadox.navigation.active.font_weight', '600') }};
            --docs-nav-active-border: {{ syntadox_value('syntadox.navigation.active.border', '#0078d7') }};
            --docs-nav-active-border-width: {{ syntadox_value('syntadox.navigation.active.border_width', '3px') }};
            --docs-nav-active-border-radius: {{ syntadox_value('syntadox.navigation.active.border_radius', '5px') }};

            --docs-toc-active-text: {{ syntadox_value('syntadox.toc.active.text', '#0078d7') }};
            --docs-toc-active-font-weight: {{ syntadox_value('syntadox.toc.active.font_weight', '600') }};
            --docs-toc-active-border: {{ syntadox_value('syntadox.toc.active.border', '#0078d7') }};
            --docs-toc-active-border-width: {{ syntadox_value('syntadox.toc.active.border_width', '2px') }};
        }
    </style>

    @if(config('syntadox.code.highlight.enabled', true))
        <link rel="stylesheet" href="{{ config('syntadox.code.highlight.css_url') }}">
    @endif
</head>
<body>
<a class="docs-skip-link" href="#docs-main-content">
    Skip to content
</a>

@if(config('syntadox.header.enabled', true))
    @include(config(
        'syntadox.views.header',
        'syntadox::partials.header'
    ))
@endif

<div class="docs-page">
    <div class="docs-layout">
        <aside
            class="docs-sidebar-left"
            id="docs-navigation"
            aria-label="Documentation navigation"
            data-docs-nav-scroll-key="syntadox-nav-scroll:{{ $area->slug }}:{{ $product->slug }}:{{ $version->slug }}:{{ $locale }}"
        >
            <div class="docs-sidebar-sticky">
                @include(config('syntadox.views.navigation', 'syntadox::partials.navigation'), [
                    'items' => $navigation,
                ])
            </div>
        </aside>

        <button
            class="docs-nav-backdrop"
            type="button"
            data-docs-nav-backdrop
            aria-label="Close navigation"
            tabindex="-1"
        ></button>

        <main
            class="docs-main"
            id="docs-main-content"
            tabindex="-1"
        >
            @if($isDraftView)
                <div class="docs-draft-view-banner">
                    <strong>Draft documentation view</strong>
                    @if($isDraftPage)
                        This page contains saved unpublished changes.
                    @else
                        No saved draft exists for this page. Showing the
                        published version.
                    @endif
                </div>
            @endif

            @if($isFallback)
                <div class="docs-fallback">
                    This page is not available in {{ strtoupper($locale) }}.
                    Showing {{ strtoupper($translation->locale) }} instead.
                </div>
            @endif

            <h1>{{ $translation->title }}</h1>
            <article class="docs-article">{!! $documentHtml !!}</article>

            @if(config('syntadox.page_navigation.enabled', true))
                @include(config(
                    'syntadox.views.page_navigation',
                    'syntadox::partials.page-navigation'
                ))
            @endif
        </main>

        <aside
            class="docs-sidebar-right"
            aria-label="{{ __('syntadox::public.page_sections', [], $locale) }}"
        >
            <div class="docs-sidebar-sticky">
                @include(config('syntadox.views.toc', 'syntadox::partials.toc'))
            </div>
        </aside>
    </div>

    @if(config('syntadox.footer.enabled', true))
        <div class="docs-footer-slot">
            @include(config(
                'syntadox.views.footer',
                'syntadox::partials.footer'
            ))
        </div>
    @endif
</div>


@if(config('syntadox.code.highlight.enabled', true))
    <script src="{{ config('syntadox.code.highlight.js_url') }}"></script>
    <script>
        document.querySelectorAll('.docs-code-block code').forEach((block) => {
            window.hljs?.highlightElement(block);
        });
    </script>
@endif

<script>
    (() => {
        let printOpenedDetails = [];

        window.addEventListener('beforeprint', () => {
            printOpenedDetails = Array.from(
                document.querySelectorAll('.docs-article details:not([open])')
            );

            printOpenedDetails.forEach((details) => {
                details.open = true;
            });
        });

        window.addEventListener('afterprint', () => {
            printOpenedDetails.forEach((details) => {
                details.open = false;
            });

            printOpenedDetails = [];
        });
    })();
</script>

<script>
    document.addEventListener('click', async (event) => {
        const button = event.target.closest('.docs-code-copy');

        if (!button) {
            return;
        }

        const code = button
            .closest('.docs-code-block')
            ?.querySelector('pre code');

        if (!code) {
            return;
        }

        const originalLabel = button.textContent;

        try {
            await navigator.clipboard.writeText(code.textContent ?? '');
            button.textContent = button.dataset.copiedLabel || 'Copied!';

            window.setTimeout(() => {
                button.textContent = originalLabel;
            }, 1400);
        } catch (error) {
            console.error('Syntadox could not copy the code block.', error);
        }
    });
</script>


@include('syntadox::partials.header-menus-script')

@include('syntadox::partials.sticky-header-script')

<script>
    (() => {
        const groups = Array.from(
            document.querySelectorAll('[data-docs-nav-group]')
        );

        if (groups.length === 0) {
            return;
        }

        const rememberState = @json((bool) config(
            'syntadox.navigation.remember_collapsed_state',
            true
        ));

        const storagePrefix = [
            'syntadox-nav',
            @json($area->slug),
            @json($product->slug),
            @json($version->slug),
        ].join(':');

        const storageKey = (group) =>
            `${storagePrefix}:${
                group.dataset.docsNavGroupKey || ''
            }`;

        const setOpen = (
            group,
            open,
            persist = true
        ) => {
            const button = group.querySelector(
                ':scope > .docs-tree-row [data-docs-nav-toggle-group]'
            );
            const children = group.querySelector(
                ':scope > [data-docs-nav-children]'
            );

            if (!button || !children) {
                return;
            }

            button.setAttribute(
                'aria-expanded',
                open ? 'true' : 'false'
            );

            button.setAttribute(
                'aria-label',
                `${open ? 'Collapse' : 'Expand'} ${
                    group.querySelector(
                        ':scope > .docs-tree-row .docs-tree-link-title'
                    )?.textContent?.trim() || 'section'
                }`
            );

            group.classList.toggle('is-open', open);

            if (rememberState && persist) {
                try {
                    window.sessionStorage.setItem(
                        storageKey(group),
                        open ? '1' : '0'
                    );
                } catch (error) {
                    // Session storage may be unavailable in hardened browsers.
                }
            }
        };

        groups.forEach((group) => {
            let open = true;

            if (rememberState) {
                try {
                    const stored =
                        window.sessionStorage.getItem(
                            storageKey(group)
                        );

                    if (stored === '0') {
                        open = false;
                    } else if (stored === '1') {
                        open = true;
                    }
                } catch (error) {
                    // Fall back to the expanded default.
                }
            }

            setOpen(group, open, false);

            const button = group.querySelector(
                ':scope > .docs-tree-row [data-docs-nav-toggle-group]'
            );

            button?.addEventListener('click', () => {
                setOpen(
                    group,
                    button.getAttribute('aria-expanded') !== 'true'
                );
            });
        });
    })();
</script>

@include('syntadox::partials.nav-scroll-script')

<script>
    (() => {
        const toggle = document.querySelector('[data-docs-nav-toggle]');
        const navigation = document.getElementById('docs-navigation');
        const backdrop = document.querySelector('[data-docs-nav-backdrop]');

        if (!toggle || !navigation) {
            return;
        }

        const setNavigationOpen = (open) => {
            document.body.classList.toggle('docs-nav-open', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.setAttribute(
                'aria-label',
                open ? 'Close navigation' : 'Open navigation'
            );
        };

        toggle.addEventListener('click', () => {
            setNavigationOpen(
                !document.body.classList.contains('docs-nav-open')
            );
        });

        backdrop?.addEventListener('click', () => {
            setNavigationOpen(false);
        });

        navigation.addEventListener('click', (event) => {
            if (
                window.matchMedia('(max-width: 799px)').matches
                && event.target.closest('a')
            ) {
                setNavigationOpen(false);
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                setNavigationOpen(false);
            }
        });

        window.matchMedia('(min-width: 800px)').addEventListener(
            'change',
            (event) => {
                if (event.matches) {
                    setNavigationOpen(false);
                }
            }
        );
    })();
</script>


<script>
    (() => {
        const links = Array.from(
            document.querySelectorAll('[data-docs-toc-link]')
        );

        if (links.length === 0) {
            return;
        }

        const items = links
            .map((link) => {
                const id = decodeURIComponent(
                    link.getAttribute('href')
                        ?.replace(/^#/, '')
                    || ''
                );

                return {
                    link,
                    heading: id
                        ? document.getElementById(id)
                        : null,
                };
            })
            .filter((item) => item.heading);

        if (items.length === 0) {
            return;
        }

        const activationRatio = Number(
            @json((float) config(
                'syntadox.toc.activation_viewport_ratio',
                0.33
            ))
        );

        let activeLink = null;
        let manuallySelectedLink = null;
        let scheduled = false;

        const setActive = (link) => {
            if (activeLink === link) {
                return;
            }

            links.forEach((candidate) => {
                const active = candidate === link;

                candidate.classList.toggle(
                    'active',
                    active
                );

                if (active) {
                    candidate.setAttribute(
                        'aria-current',
                        'location'
                    );
                } else {
                    candidate.removeAttribute(
                        'aria-current'
                    );
                }
            });

            activeLink = link;
        };

        const updateActiveSection = () => {
            scheduled = false;

            /*
             * A TOC click may scroll to a heading that physically cannot
             * reach the activation line because the document ends first.
             * Keep the explicitly selected TOC item active until the reader
             * intentionally scrolls again.
             */
            if (manuallySelectedLink) {
                setActive(manuallySelectedLink);
                return;
            }

            if (window.scrollY <= 1) {
                setActive(items[0].link);
                return;
            }

            const activationTop =
                window.innerHeight * activationRatio;

            let current = items[0];

            for (const item of items) {
                const top =
                    item.heading
                        .getBoundingClientRect()
                        .top;

                if (top <= activationTop) {
                    current = item;
                    continue;
                }

                break;
            }

            /*
             * Deliberately no "bottom of document = last TOC item" rule.
             * A heading becomes active only after it reaches the configured
             * activation position.
             */
            setActive(current.link);
        };

        const scheduleUpdate = () => {
            if (scheduled) {
                return;
            }

            scheduled = true;
            window.requestAnimationFrame(
                updateActiveSection
            );
        };

        const releaseManualSelection = () => {
            if (!manuallySelectedLink) {
                return;
            }

            manuallySelectedLink = null;
            scheduleUpdate();
        };

        links.forEach((link) => {
            link.addEventListener('click', () => {
                manuallySelectedLink = link;
                setActive(link);
            });
        });

        /*
         * Scroll events caused by clicking an anchor must not immediately
         * undo that explicit selection. Only real reader scroll intent
         * releases it.
         */
        window.addEventListener(
            'wheel',
            releaseManualSelection,
            { passive: true }
        );

        window.addEventListener(
            'touchstart',
            releaseManualSelection,
            { passive: true }
        );

        window.addEventListener('keydown', (event) => {
            if (
                [
                    'ArrowUp',
                    'ArrowDown',
                    'PageUp',
                    'PageDown',
                    'Home',
                    'End',
                    ' ',
                ].includes(event.key)
            ) {
                releaseManualSelection();
            }
        });

        window.addEventListener(
            'scroll',
            scheduleUpdate,
            { passive: true }
        );

        window.addEventListener(
            'resize',
            scheduleUpdate,
            { passive: true }
        );

        scheduleUpdate();
    })();
</script>


<script>
    (() => {
        const search = document.querySelector('[data-docs-search]');
        const input = search?.querySelector('[data-docs-search-input]');
        const results = search?.querySelector('[data-docs-search-results]');

        if (!search || !input || !results) {
            return;
        }

        const minLength = Number(@json((int) config('syntadox.search.min_length', 2)));
        const debounceMs = Number(@json((int) config('syntadox.search.debounce_ms', 180)));
        const noResultsLabel = @json(config('syntadox.search.no_results', 'No results found.'));
        const fallbackLabel = @json(config('syntadox.search.fallback_label', 'fallback'));

        let timer = null;
        let controller = null;

        const escapeHtml = (value) => {
            const element = document.createElement('div');
            element.textContent = value ?? '';
            return element.innerHTML;
        };

        const close = () => {
            results.hidden = true;
            results.innerHTML = '';
        };

        const render = (items) => {
            if (items.length === 0) {
                results.innerHTML = `<div class="docs-search-empty">${escapeHtml(noResultsLabel)}</div>`;
                results.hidden = false;
                return;
            }

            const scope = search.querySelector('[data-docs-search-scope]:checked')?.value;
            results.innerHTML = items.map((item) => {
                const fallback = item.is_fallback
                    ? ` · ${escapeHtml(String(item.locale).toUpperCase())} · ${escapeHtml(fallbackLabel)}`
                    : ` · ${escapeHtml(String(item.locale).toUpperCase())}`;
                const draft = item.is_draft
                    ? ' · Draft'
                    : '';
                const place = (scope === 'all'
                    ? [item.area, item.product, item.version]
                    : [item.product, item.version]
                ).filter((part) => part).map((part) => escapeHtml(part)).join(' · ');

                return `
                    <a class="docs-search-result" href="${escapeHtml(item.url)}">
                        <span class="docs-search-result-title">${escapeHtml(item.title)}</span>
                        <span class="docs-search-result-meta">${place}${fallback}${draft}</span>
                        ${item.snippet ? `<span class="docs-search-result-snippet">${escapeHtml(item.snippet)}</span>` : ''}
                    </a>
                `;
            }).join('');

            results.hidden = false;
        };

        const runSearch = async () => {
            const query = input.value.trim();

            if (query.length < minLength) {
                controller?.abort();
                close();
                return;
            }

            controller?.abort();
            controller = new AbortController();

            const url = new URL(search.dataset.searchUrl, window.location.origin);
            url.searchParams.set('q', query);

            try {
                const response = await fetch(url, {
                    headers: { 'Accept': 'application/json' },
                    signal: controller.signal,
                });

                if (!response.ok) {
                    close();
                    return;
                }

                const payload = await response.json();
                render(Array.isArray(payload.results) ? payload.results : []);
            } catch (error) {
                if (error.name !== 'AbortError') {
                    close();
                }
            }
        };

        const storageKey = 'syntadox-search-scope';
        const scopeInputs = search.querySelectorAll('[data-docs-search-scope]');

        if (scopeInputs.length > 0) {
            const applyScope = (scope, persist) => {
                const next = scope === 'all' ? 'all' : 'area';
                const url = next === 'all'
                    ? search.dataset.searchUrlAll
                    : search.dataset.searchUrlArea;

                if (url) {
                    search.dataset.searchUrl = url;
                }

                scopeInputs.forEach((scopeInput) => {
                    scopeInput.checked = scopeInput.value === next;
                });

                if (persist) {
                    try {
                        sessionStorage.setItem(storageKey, next);
                    } catch (error) {
                    }
                }
            };

            let storedScope = 'area';

            try {
                storedScope = sessionStorage.getItem(storageKey) === 'all' ? 'all' : 'area';
            } catch (error) {
                storedScope = 'area';
            }

            applyScope(storedScope, false);

            scopeInputs.forEach((scopeInput) => {
                scopeInput.addEventListener('change', () => {
                    if (!scopeInput.checked) {
                        return;
                    }

                    applyScope(scopeInput.value, true);

                    if (input.value.trim().length >= minLength) {
                        runSearch();
                    }
                });
            });
        }

        input.addEventListener('input', () => {
            window.clearTimeout(timer);
            timer = window.setTimeout(runSearch, debounceMs);
        });

        input.addEventListener('focus', () => {
            if (input.value.trim().length >= minLength) {
                runSearch();
            }
        });

        document.addEventListener('click', (event) => {
            if (!search.contains(event.target)) {
                close();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && document.activeElement === input) {
                close();
                input.blur();
            }
        });
    })();
</script>

</body>
</html>
