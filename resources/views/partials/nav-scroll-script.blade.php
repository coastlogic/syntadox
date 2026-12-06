<script>
    (() => {
        const roots = Array.from(
            document.querySelectorAll('[data-docs-nav-scroll-key]')
        );

        if (roots.length === 0) {
            return;
        }

        const scrollContainer = (root) => {
            const sticky = root.querySelector('.docs-sidebar-sticky');
            const candidates = [];

            if (sticky) {
                candidates.push(sticky);
            }

            candidates.push(root);

            for (const element of candidates) {
                const overflowY = window.getComputedStyle(element).overflowY;

                if (overflowY === 'auto' || overflowY === 'scroll') {
                    return element;
                }
            }

            return sticky || root;
        };

        const readStored = (key) => {
            try {
                return window.sessionStorage.getItem(key);
            } catch (error) {
                return null;
            }
        };

        const writeStored = (key, value) => {
            try {
                window.sessionStorage.setItem(key, value);
            } catch (error) {
                // Session storage may be unavailable in hardened browsers.
            }
        };

        roots.forEach((root) => {
            const key = root.dataset.docsNavScrollKey;

            if (!key) {
                return;
            }

            const save = () => {
                writeStored(key, String(scrollContainer(root).scrollTop));
            };

            const restore = () => {
                const scroller = scrollContainer(root);
                const stored = readStored(key);

                if (stored !== null && stored !== '') {
                    const top = Number(stored);

                    if (Number.isFinite(top)) {
                        scroller.scrollTop = top;
                    }
                }

                const active = root.querySelector(
                    'a.active, a[aria-current="page"]'
                );

                if (!active) {
                    return;
                }

                const scrollerBox = scroller.getBoundingClientRect();
                const activeBox = active.getBoundingClientRect();
                const visible =
                    activeBox.top >= scrollerBox.top
                    && activeBox.bottom <= scrollerBox.bottom;

                if (!visible) {
                    active.scrollIntoView({
                        block: 'nearest',
                        inline: 'nearest',
                    });
                }
            };

            let scheduled = false;

            const onScroll = () => {
                if (scheduled) {
                    return;
                }

                scheduled = true;
                window.requestAnimationFrame(() => {
                    scheduled = false;
                    save();
                });
            };

            [root, root.querySelector('.docs-sidebar-sticky')]
                .filter(Boolean)
                .forEach((element) => {
                    element.addEventListener(
                        'scroll',
                        onScroll,
                        { passive: true }
                    );
                });

            root.addEventListener('click', (event) => {
                if (event.target.closest('a[href]')) {
                    save();
                }
            });

            window.addEventListener('pagehide', save);

            restore();
            window.requestAnimationFrame(restore);
            window.setTimeout(
                restore,
                Number(@json((int) config('syntadox.navigation.animation_ms', 180)))
            );
        });
    })();
</script>
