# Syntadox

Syntadox is a documentation package for Laravel. It adds a public documentation site and a Markdown editor to any Laravel 12 or 13 application.

- **One documentation project** with any number of versions and languages.
- **Markdown editor** (EasyMDE) with split preview, drag-and-drop page tree, image upload by paste or drop, and keyboard shortcuts.
- **Drafts**: save, preview, discard and publish. Signed-in users can browse a whole version with its drafts (`?draft=1`).
- **Rendering**: GitHub-flavoured Markdown, callout blocks (`::tip`, `::warning`, `::info`, `::note`, `::details`), table of contents with scroll spy, code copy buttons and optional syntax highlighting.
- **Search** across the documentation, with a pluggable driver.
- **Version copies**: start a new release from an existing version's page tree.
- **Change history** of the last edits per page.
- **Optional login** with password reset and user management, or use your app's own authentication.
- **Web installer** for documentation-only apps.
- **Footer links** to your own imprint and privacy policy. Syntadox ships no legal texts; [Data processing](docs/developer-guide/data-processing.md) lists what data it processes.
- **Branding** through config, and every Blade view can be published and replaced.

Syntadox has **no role system**: published documentation is public, and everyone who can sign in may edit, publish and manage users.

The full manual is in [`docs/`](docs/README.md): a [Developer Guide](docs/developer-guide/README.md) for installing and configuring the package and an [Editor Guide](docs/editor-guide/README.md) for writing documentation.

## Requirements

- PHP 8.3 or newer with `ext-dom`
- Laravel 12 or 13
- A database supported by Laravel

## Installation

### New documentation site

```bash
laravel new docs
cd docs
composer require coastlogic/syntadox
php artisan serve
```

Open `http://localhost:8000/docs/install`. The installer writes the database and mail settings to `.env`, runs the migrations, creates the first user and locks itself afterwards.

### Existing Laravel application

```bash
composer require coastlogic/syntadox
php artisan migrate
```

If your app already has a login, Syntadox uses it: every user who is signed in on the configured guard can open `/docs/editor`. If your app has users who must not edit the documentation, give Syntadox its own guard (`SYNTADOX_AUTH_GUARD`).

If you want Syntadox to handle login itself, enable it and create a user:

```bash
php artisan syntadox:user you@example.com --name="Your Name"
```

```env
SYNTADOX_AUTH=true
```

### Demo content

To try Syntadox on a throwaway database:

```bash
php artisan db:seed --class="Syntadox\Docs\Database\Seeders\DemoSeeder"
```

Syntadox hosts one documentation project per installation. The demo creates it, so delete it in the editor (project menu → **Delete documentation…**) before you write your own documentation.

## URLs

| Path | Purpose |
| --- | --- |
| `/docs` | Public documentation |
| `/docs/editor` | Editor (sign-in required) |
| `/docs/users` | User management (only with `SYNTADOX_AUTH=true`) |
| `/docs/login` | Login (only with `SYNTADOX_AUTH=true`) |
| `/docs/install` | Web installer (until the first user exists) |

The `docs` prefix is configurable.

## Configuration

Don't publish the whole config file. Create `config/syntadox.php` in your app and list only the keys you change. Syntadox merges it into its defaults:

```php
<?php

return [
    'locales' => [
        'en' => 'English',
        'de' => 'Deutsch',
    ],

    'branding' => [
        'name' => 'Acme Docs',
        'logo' => '/images/logo.svg',
        'accent' => '#0f766e',
    ],
];
```

The most common environment variables:

| Variable | Default | Purpose |
| --- | --- | --- |
| `SYNTADOX_AUTH` | `false` | Syntadox handles login, password reset and user management |
| `SYNTADOX_AUTH_GUARD` | app default | Guard used to decide who is signed in |
| `SYNTADOX_AUTH_PASSWORD_RESET_EMAIL` | `true` | Send reset emails instead of setting passwords by hand |
| `SYNTADOX_INSTALL` | `true` | Enable the web installer while no user exists |
| `SYNTADOX_UI_LOCALE` | app locale | Language of the editor interface (`en`, `de`) |
| `SYNTADOX_PREVIEW_MODE` | `split` | `split` or `off` |
| `SYNTADOX_SEARCH_DRIVER` | `sql` | `sql` or `custom` |
| `SYNTADOX_AREA_SLUG` | `public` | Second URL segment (`/docs/public/...`); set it before creating the project |
| `SYNTADOX_IMPRINT_URL` | empty | Footer link to your imprint |
| `SYNTADOX_PRIVACY_URL` | empty | Footer link to your privacy policy |

See [`config/syntadox.php`](config/syntadox.php) for every option.

## Customizing views

Publish only what you want to change:

```bash
php artisan vendor:publish --tag=syntadox-header
php artisan vendor:publish --tag=syntadox-public-templates
php artisan vendor:publish --tag=syntadox-legal-links
php artisan vendor:publish --tag=syntadox-views
php artisan vendor:publish --tag=syntadox-lang
```

## Custom search

The default driver searches the database with `LIKE` queries. To use a search engine, implement `Syntadox\Docs\Contracts\DocumentationSearchDriver`, then set:

```env
SYNTADOX_SEARCH_DRIVER=custom
SYNTADOX_SEARCH_CLASS="App\Search\DocsSearch"
```

Run `php artisan syntadox:search-sync` once to fill the index. After that, publishing a page updates it.

## Artisan commands

| Command | Purpose |
| --- | --- |
| `syntadox:user {email}` | Create or update a user who can sign in |
| `syntadox:cleanup-images` | Delete expired temporary image uploads |
| `syntadox:search-sync` | Rebuild the index of a custom search driver |

## Testing

```bash
composer install
composer test
```

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). Report security issues as described in [SECURITY.md](SECURITY.md).

## License

Syntadox is open-source software licensed under the [MIT license](LICENSE).
