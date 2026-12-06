<?php

return [
    'route_prefix' => 'docs',

    /*
    |--------------------------------------------------------------------------
    | Documentation area
    |--------------------------------------------------------------------------
    |
    | Syntadox hosts one documentation project. It lives in a single area
    | that is created automatically with the project and is not shown in
    | the UI. The slug is the second URL segment (/docs/{slug}/...).
    | Changing it later changes every documentation URL.
    |
    */
    'area' => [
        'name' => env('SYNTADOX_AREA_NAME', 'Documentation'),
        'slug' => env('SYNTADOX_AREA_SLUG', 'public'),
    ],

    'default_locale' => 'en',
    'fallback_locale' => 'en',

    'locales' => [
        'en' => 'English',
    ],

    /*
    |--------------------------------------------------------------------------
    | Editor UI locale
    |--------------------------------------------------------------------------
    |
    | Language of editor chrome (menus, dialogs, buttons). This is independent
    | of the documentation content locale in the URL. Leave null to follow
    | the host application locale (APP_LOCALE).
    |
    */
    'ui_locale' => env('SYNTADOX_UI_LOCALE'),

    'middleware' => ['web'],

    /*
    |--------------------------------------------------------------------------
    | Optional package login
    |--------------------------------------------------------------------------
    |
    | Syntadox does not replace the host application's authentication.
    | It uses the standard Laravel users table from the host install.
    |
    | Keep this disabled when the host already has /login. Enable it for a
    | documentation-only Laravel app that has no login UI yet.
    |
    */
    'auth' => [
        'enabled' => env('SYNTADOX_AUTH', false),
        'guard' => env('SYNTADOX_AUTH_GUARD'),
        'redirect' => env('SYNTADOX_AUTH_REDIRECT'),

        /*
         * Create, update and delete Laravel users from /docs/users.
         * Only used when package auth is enabled (SYNTADOX_AUTH).
         * Host applications that own login keep this off automatically.
         */
        'manage_users' => env('SYNTADOX_AUTH_MANAGE_USERS', true),

        /*
         * Logged-in users can change their own password. Only used when
         * package auth is enabled.
         */
        'password_self_service' => env(
            'SYNTADOX_AUTH_PASSWORD_SELF_SERVICE',
            true
        ),

        /*
         * When true, new users get a password reset email and the login page
         * offers “Forgot password?”. Set false when the app has no mailer:
         * administrators set a password by hand instead.
         */
        'password_reset_email' => env(
            'SYNTADOX_AUTH_PASSWORD_RESET_EMAIL',
            true
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | GUI installer
    |--------------------------------------------------------------------------
    |
    | /docs/install is available until the first user exists or the lock file
    | is written. Host applications that already have users never see it.
    | Disable it explicitly when the host owns setup (artisan migrate + users).
    |
    */
    'install' => [
        'enabled' => env('SYNTADOX_INSTALL', true),
        'lock_path' => env('SYNTADOX_INSTALL_LOCK'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Markdown editor
    |--------------------------------------------------------------------------
    |
    | Syntadox uses EasyMDE by default. The URLs are configurable so a host
    | project can use its own CDN, mirror, or locally hosted copies. Set the
    | driver to "textarea" to disable the enhanced editor without changing the
    | package views.
    |
    */
    'editor' => [
        'driver' => env('SYNTADOX_EDITOR', 'easymde'),

        /*
         * Server-side Laravel session key used to remember the selected
         * editor view (editor / split / preview) while the session lives.
         */
        'view_session_key' => 'syntadox.editor.view_mode',

        'warn_unsaved_changes' => true,

        'shortcuts' => [
            'save_draft' => true,
            'publish' => true,
        ],

        'easymde' => [
            'css_url' => env(
                'SYNTADOX_EASYMDE_CSS',
                'https://cdn.jsdelivr.net/npm/easymde@2.21.0/dist/easymde.min.css'
            ),
            'js_url' => env(
                'SYNTADOX_EASYMDE_JS',
                'https://cdn.jsdelivr.net/npm/easymde@2.21.0/dist/easymde.min.js'
            ),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Editor preview
    |--------------------------------------------------------------------------
    |
    | Supported modes:
    |
    | split   Preview beside the Markdown editor in the same browser tab.
    | off     Disable editor preview completely.
    |
    */
    'preview' => [
        'mode' => env('SYNTADOX_PREVIEW_MODE', 'split'),

        'split' => [
            /*
             * live   = update while typing (debounced)
             * blur   = update when editor/title loses focus
             * manual = only Refresh button or view switch
             */
            'update' => 'blur',

            'debounce_ms' => 250,

            // Open EasyMDE's native side-by-side mode on editor load.
            'open_side_by_side' => true,

            // Keep the native side-by-side view inside the editor page.
            'side_by_side_fullscreen' => false,

            // Synchronize editor and preview scrolling.
            'sync_scroll' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Public documentation search
    |--------------------------------------------------------------------------
    |
    | The header offers two scopes. Both prefer the requested locale and
    | then the fallback locale, and both search published translations
    | only (the published snapshot, not saved drafts).
    |
    | This area:
    | - the open area
    | - the open version slug across products in that area
    |
    | All documentation:
    | - every area
    | - each product's current public version only
    |
    | show_scope controls that choice in the header. It defaults to true.
    | The choice is still hidden when there is only one area,
    | because both scopes would search the same documentation. Set it to
    | false to keep search in the open area.
    |
    | Drivers:
    |     sql     Default. LIKE queries against the database. No index, no keys.
    |     custom  A class that implements DocumentationSearchDriver. Its
    |             index is written on publish and when a version is made
    |             current, not when a draft is saved. Run
    |             `php artisan syntadox:search-sync` to rebuild it.
    |
    */
    'search' => [
        'enabled' => true,
        'show_scope' => true,
        'driver' => env('SYNTADOX_SEARCH_DRIVER', 'sql'),
        'class' => env('SYNTADOX_SEARCH_CLASS'),

        'min_length' => 2,
        'min_term_length' => 2,

        /*
         * Multiple terms are combined with AND. Keep this bounded so a very
         * long user input cannot create an unnecessarily large SQL query.
         */
        'max_terms' => 8,

        'limit' => 20,
        'debounce_ms' => 180,
        'placeholder' => 'Search documentation…',
        'aria_label' => 'Search documentation',
        'no_results' => 'No results found.',
        'fallback_label' => 'fallback',

    ],

    /*
    |--------------------------------------------------------------------------
    | Public documentation branding
    |--------------------------------------------------------------------------
    |
    | These values customize the supplied public and editor headers without
    | replacing their Blade templates. Set docs.views.header or
    | docs.views.editor_header to a host view when complete control is
    | required.
    |
    */
    'branding' => [
        'name' => 'Documentation',
        'logo' => null,
        'logo_alt' => 'Documentation',
        'logo_height' => '30px',
        'favicon' => '/favicon.svg',

        // Primary visual accent used by the supplied public theme.
        'accent' => '#0078d7',
        'accent_hover' => '#006cbe',
        'accent_soft' => '#e8f3fc',
        'accent_soft_hover' => '#dceefa',
        'accent_text' => '#005a9e',

        'header_background' => '#ffffff',
        'header_text' => '#172033',
        'header_muted' => '#667085',
        'header_border' => '#dfe6ee',
    ],

    /*
    |--------------------------------------------------------------------------
    | Main content width
    |--------------------------------------------------------------------------
    |
    | Maximum width of the public documentation column. Navigation and the
    | table of contents remain separate columns. Any valid CSS length works,
    | for example 1100px, 70rem or 72ch.
    |
    */
    'content' => [
        'max_width' => '1100px',
    ],

    /*
    |--------------------------------------------------------------------------
    | Navigation appearance
    |--------------------------------------------------------------------------
    |
    | Styling for the currently selected documentation page in the left
    | navigation. Empty values fall back to the package CSS defaults.
    |
    */
    'navigation' => [
        // Desktop width of the left navigation column.
        'width' => '320px',

        /*
         * Collapse navigation groups at this depth. 0 means only top-level
         * groups such as Developer Guide / Editor Guide.
         */
        'collapsible' => true,
        'collapsible_depth' => 0,

        /*
         * Keep manually opened/closed groups while navigating inside the
         * current browser tab. No cookie is used.
         */
        'remember_collapsed_state' => true,
        'animation_ms' => 180,

        'active' => [
            'background' => '#e8f3fc',
            'text' => '#005a9e',
            'font_weight' => '600',
            'border' => '#0078d7',
            'border_width' => '3px',
            'border_radius' => '5px',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | "On this page" appearance
    |--------------------------------------------------------------------------
    |
    | The heading text is a translation (`syntadox::public.on_this_page`),
    | not a config value. Override it in lang/vendor/syntadox/{locale}/public.php.
    | The current H2/H3 section is highlighted automatically while scrolling.
    | Syntadox measures [data-docs-sticky-header] dynamically. If a custom
    | template does not provide that marker, fallback_scroll_offset is used.
    |
    */
    'toc' => [
        // Desktop width of the right table-of-contents column.
        'width' => '260px',

        'fallback_scroll_offset' => 20,
        'header_gap' => 20,

        /*
         * A heading becomes active when it reaches roughly this point in the
         * viewport. 0.33 means the upper third.
         */
        'activation_viewport_ratio' => 0.33,

        'active' => [
            'text' => '#0078d7',
            'font_weight' => '600',
            'border' => '#0078d7',
            'border_width' => '2px',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Editing log
    |--------------------------------------------------------------------------
    |
    | off      Do not store editor activity.
    | last     Keep only the latest editor action per translation.
    | actions  Keep the action history without content snapshots.
    | full     Keep action history plus title/content snapshots.
    |
    */
    'logging' => [
        'level' => 'actions',
        'editor_history_limit' => 12,
        'user_name_fields' => ['name', 'email'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Documentation images
    |--------------------------------------------------------------------------
    |
    | Standard Markdown images remain valid:
    |
    | ![Alternative text](/image.png)
    |
    | Syntadox can upload images from the editor toolbar, drag & drop and
    | clipboard paste. Uploaded files use Laravel's filesystem abstraction.
    |
    | Optional width extension:
    |
    | ![Screenshot](/image.png){width=50%}
    | ![Screenshot](/image.png){width=640px}
    |
    */
    'images' => [
        'enabled' => true,
        'disk' => 'public',
        'path' => 'syntadox',
        'max_size_kb' => 5120,

        /*
         * route  Serve files through Syntadox. No storage:link is required.
         * disk   Use the disk's own URLs (S3, a CDN, or php artisan storage:link).
         */
        'delivery' => env('SYNTADOX_IMAGE_DELIVERY', 'route'),

        /*
         * Safety net for abandoned browser sessions. Used by the cleanup
         * command below.
         */
        'temporary_retention_hours' => 24,

        'allowed_extensions' => [
            'jpg',
            'jpeg',
            'png',
            'webp',
            'gif',
        ],

        'resize' => [
            'min_percent' => 10,
            'max_percent' => 100,
            'min_px' => 50,
            'max_px' => 2400,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Code blocks
    |--------------------------------------------------------------------------
    |
    | Use standard fenced Markdown:
    |
    | ```php
    | echo 'Hello';
    | ```
    |
    | The language is displayed as a label. Optional Highlight.js syntax
    | highlighting can be disabled or pointed to local assets.
    |
    */
    'code' => [
        'languages' => [
            'php' => 'PHP',
            'js' => 'JavaScript',
            'javascript' => 'JavaScript',
            'ts' => 'TypeScript',
            'typescript' => 'TypeScript',
            'sql' => 'SQL',
            'html' => 'HTML',
            'css' => 'CSS',
            'json' => 'JSON',
            'xml' => 'XML',
            'yaml' => 'YAML',
            'yml' => 'YAML',
            'bash' => 'Bash',
            'shell' => 'Shell',
            'powershell' => 'PowerShell',
            'ps1' => 'PowerShell',
            'csharp' => 'C#',
            'cs' => 'C#',
            'java' => 'Java',
            'python' => 'Python',
            'py' => 'Python',
        ],

        'copy' => [
            'label' => 'Copy',
            'copied_label' => 'Copied!',
            'aria_label' => 'Copy code',
        ],

        'highlight' => [
            'enabled' => true,
            'css_url' => 'https://cdn.jsdelivr.net/gh/highlightjs/cdn-release@11.11.1/build/styles/github.min.css',
            'js_url' => 'https://cdn.jsdelivr.net/gh/highlightjs/cdn-release@11.11.1/build/highlight.min.js',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Documentation blocks
    |--------------------------------------------------------------------------
    |
    | Authors can use:
    |
    | ::warning Optional title
    | Markdown content
    | ::
    |
    | ::tip
    | Markdown content
    | ::
    |
    | ::info
    | ::note
    | ::details Optional title
    | ::space
    |
    | Colors and icons/images belong to the project/theme configuration rather
    | than the Markdown itself. "image" takes precedence over "icon".
    |
    */
    'blocks' => [
        'warning' => [
            'title' => 'Warning',
            'icon' => '⚠',
            'image' => null,
            'background' => '#fff7ed',
            'border' => '#f97316',
            'text' => '#7c2d12',
            'title_color' => '#9a3412',
        ],

        'tip' => [
            'title' => 'Tip',
            'icon' => '💡',
            'image' => null,
            'background' => '#f0fdf4',
            'border' => '#22c55e',
            'text' => '#14532d',
            'title_color' => '#166534',
        ],

        'info' => [
            'title' => 'Info',
            'icon' => 'ℹ',
            'image' => null,
            'background' => '#eff6ff',
            'border' => '#3b82f6',
            'text' => '#005a9e',
            'title_color' => '#1d4ed8',
        ],

        'note' => [
            'title' => 'Note',
            'icon' => '●',
            'image' => null,
            'background' => '#f8fafc',
            'border' => '#94a3b8',
            'text' => '#334155',
            'title_color' => '#334155',
        ],

        'details' => [
            'title' => 'Details',
            'icon' => '',
            'image' => null,
            'background' => '#f8fafc',
            'border' => '#cbd5e1',
            'text' => '#1f2937',
            'title_color' => '#111827',
        ],

        'space' => [
            'height' => '1rem',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Accessibility / print
    |--------------------------------------------------------------------------
    */
    'accessibility' => [
        'skip_link' => true,
    ],

    'print' => [
        'enabled' => true,
        'show_footer' => true,
        'show_url_after_links' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Package assets
    |--------------------------------------------------------------------------
    |
    | By default CSS is served directly from this installed package so package
    | updates cannot be hidden by an older public/vendor copy. Set this to true
    | only when the host intentionally publishes and maintains its own CSS.
    |
    */
    'assets' => [
        'prefer_published' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Public documentation header
    |--------------------------------------------------------------------------
    |
    | The header is optional. Its template controls its own height entirely.
    | Syntadox does not reserve a fixed header height in the page layout.
    |
    */
    'header' => [
        'enabled' => true,
        'show_version' => true,
        'version_prefix' => 'Version',
    ],

    /*
    |--------------------------------------------------------------------------
    | Previous / next page navigation
    |--------------------------------------------------------------------------
    |
    | Optional and template-driven. When disabled, no navigation markup and
    | no layout space are rendered.
    |
    */
    'page_navigation' => [
        'enabled' => true,
        'previous_label' => 'Previous',
        'next_label' => 'Next',
        'show_page_title' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Public documentation footer
    |--------------------------------------------------------------------------
    |
    | Optional and template-driven. The selected Blade view controls its own
    | width, height, spacing and content.
    |
    */
    'footer' => [
        'enabled' => true,
        'text' => 'Documentation',
        'show_version' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Legal links
    |--------------------------------------------------------------------------
    |
    | Syntadox ships no legal texts. Point the footer at the imprint and
    | privacy pages the operator already has. Each entry is a label key and
    | a URL; entries with an empty URL are not shown. Labels come from
    | syntadox::ui.legal_links.<key>; unknown keys use the key as label.
    |
    |     'legal_links' => [
    |         'imprint' => 'https://example.com/imprint',
    |         'privacy' => 'https://example.com/privacy',
    |         'terms' => 'https://example.com/terms',
    |     ],
    |
    */
    'legal_links' => [
        'imprint' => env('SYNTADOX_IMPRINT_URL'),
        'privacy' => env('SYNTADOX_PRIVACY_URL'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Public and editor documentation templates
    |--------------------------------------------------------------------------
    |
    | Every public UI component can be replaced by a Blade view from the host
    | application. The editor uses a separate header (and switchers) because
    | those links must stay on editor routes instead of public documentation
    | URLs. Replacing the public header does not change the editor.
    |
    |     'header' => 'syntadox.header',
    |     'editor_header' => 'syntadox.editor-header',
    |     'product_switcher' => 'syntadox.products',
    |
    */
    'views' => [
        'header' => 'syntadox::partials.header',
        'product_switcher' => 'syntadox::partials.product-switcher',
        'version_switcher' => 'syntadox::partials.version-switcher',
        'language_switcher' => 'syntadox::partials.language-switcher',
        'navigation' => 'syntadox::partials.navigation',
        'toc' => 'syntadox::partials.toc',
        'page_navigation' => 'syntadox::partials.page-navigation',
        'footer' => 'syntadox::partials.footer',
        'editor_header' => 'syntadox::editor.header',
        'editor_product_switcher' => 'syntadox::editor.product-switcher',
        'editor_version_switcher' => 'syntadox::editor.version-switcher',
        'editor_language_switcher' => 'syntadox::editor.language-switcher',
    ],

    /*
    |--------------------------------------------------------------------------
    | User display in package administration
    |--------------------------------------------------------------------------
    |
    | Syntadox reads users from the configured Laravel auth provider model.
    | These fields are only used for display in the user administration.
    |
    */
    'user_display' => [
        'primary' => 'name',
        'secondary' => 'email',
    ],

];
