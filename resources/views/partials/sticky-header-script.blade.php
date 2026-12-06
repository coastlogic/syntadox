<script>
    (() => {
        const root = document.documentElement;
        const header = document.querySelector(
            '[data-docs-sticky-header]'
        );

        const updateHeaderHeight = () => {
            const height = header
                ? Math.max(
                    0,
                    Math.ceil(
                        header.getBoundingClientRect().height
                    )
                )
                : 0;

            root.style.setProperty(
                '--docs-sticky-header-height',
                `${height}px`
            );
        };

        updateHeaderHeight();

        if (header && 'ResizeObserver' in window) {
            const observer = new ResizeObserver(
                updateHeaderHeight
            );
            observer.observe(header);
        }

        window.addEventListener(
            'resize',
            updateHeaderHeight,
            { passive: true }
        );
    })();
</script>
