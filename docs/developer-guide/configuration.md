# Configuration

Do **not** publish the full package config. Create `config/syntadox.php` in the host app and list **only** keys you want to change. Syntadox merges that file recursively into the package defaults. New package keys keep their defaults until you override them.

```php
<?php

return [
    'route_prefix' => 'docs',
    'default_locale' => 'en',
    'fallback_locale' => 'en',
    'ui_locale' => 'en',
    'locales' => [
        'en' => 'English',
        'de' => 'Deutsch',
    ],
    'header' => [
        'show_version' => 'auto',
    ],

    'branding' => [
        'name' => 'Acme Docs',
        'accent' => '#0f766e',
    ],

    'content' => [
        'max_width' => '1100px',
    ],
];
```

## Header chrome (public only)

`syntadox.header.show_version` accepts `true`, `false`, or `auto` (hide when only one version exists). The project name always stays visible. Direct URLs still work. The editor header is unchanged.

## Area

The project lives in one area that is created with it and never shown in the UI. Its slug is the second URL segment:

```dotenv
SYNTADOX_AREA_SLUG=public
SYNTADOX_AREA_NAME=Documentation
```

Set the slug before you create the project. Changing it later changes every documentation URL.

## Settings people change most

| Key | What it does |
| --- | --- |
| `route_prefix` | URL prefix (`docs` → `/docs/...`) |
| `locales` / `default_locale` / `fallback_locale` | Content languages |
| `ui_locale` | Editor chrome language (`null` follows `APP_LOCALE`) |
| `auth.enabled` | Package owns login, logout, passwords and user management |
| `auth.password_reset_email` | Reset mail vs set password by hand |
| `area.slug` | Second URL segment (`/docs/{slug}/...`) |
| `header.show_version` | Public version switcher |
| `branding` | Name, logo, accent colors |
| `content.max_width` | Main column width |
| `preview.mode` | `split` or `off` |
| `blocks.*` | Callout colors and icons |

Environment-specific values belong in `.env` and are read from the **package** config via `env()`, or from your slim host file if you copy those keys.

```env
SYNTADOX_AUTH=true
SYNTADOX_AUTH_PASSWORD_RESET_EMAIL=false
SYNTADOX_UI_LOCALE=de
SYNTADOX_INSTALL=false
```

> [!WARNING]
> Publishing the entire package `config/syntadox.php` duplicates a large file that goes stale when the package adds keys. Override only what you need.
