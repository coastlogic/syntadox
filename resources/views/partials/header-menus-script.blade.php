<script>
    (() => {
        const menus = Array.from(
            document.querySelectorAll('.docs-header-menu')
        );

        document.addEventListener('click', (event) => {
            const opener = event.target.closest('[data-docs-open-dialog]');

            if (! opener) {
                return;
            }

            const dialog = document.getElementById(
                opener.getAttribute('data-docs-open-dialog')
            );

            if (! dialog) {
                return;
            }

            event.preventDefault();
            opener.closest('details')?.removeAttribute('open');
            dialog.showModal();
        });

        if (menus.length === 0) {
            return;
        }

        menus.forEach((menu) => {
            menu.addEventListener('toggle', () => {
                if (! menu.open) {
                    return;
                }

                menus.forEach((other) => {
                    if (other !== menu) {
                        other.removeAttribute('open');
                    }
                });
            });
        });

        document.addEventListener('click', (event) => {
            if (event.target.closest('.docs-header-menu')) {
                return;
            }

            menus.forEach((menu) => {
                menu.removeAttribute('open');
            });
        });

        document.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape') {
                return;
            }

            menus.forEach((menu) => {
                menu.removeAttribute('open');
            });
        });
    })();
</script>
