# Data processing & legal links

Syntadox ships **no legal texts**: no imprint, no privacy policy, no cookie banner and no contact form. The operator of the site is responsible for those. This page lists what the package itself stores and loads, so you can describe it in your own privacy policy.

> [!WARNING]
> This page describes the package's behaviour. It is not legal advice. Your host application, server, mailer and any other services you add process data too.

## Footer links

Link the pages you already publish. Empty values are not shown.

```dotenv
SYNTADOX_IMPRINT_URL=https://example.com/imprint
SYNTADOX_PRIVACY_URL=https://example.com/privacy
```

More links go into `config/syntadox.php`:

```php
'legal_links' => [
    'imprint' => env('SYNTADOX_IMPRINT_URL'),
    'privacy' => env('SYNTADOX_PRIVACY_URL'),
    'terms' => 'https://example.com/terms',
],
```

Labels come from `syntadox::ui.legal_links.<key>`. A key without a translation is shown as its headline (`terms` → `Terms`). The web installer asks for the imprint and privacy URLs and writes them to `.env`.

## Cookies

Syntadox sets no cookies of its own. It uses those of the Laravel host application:

| Cookie | Set by | Purpose |
| --- | --- | --- |
| Session (`SESSION_COOKIE`, default `laravel_session`) | Laravel | Sign-in, CSRF protection, flash messages, editor view mode |
| `XSRF-TOKEN` | Laravel | CSRF protection for form and fetch requests |
| `remember_web_…` | Laravel | Only when “Remember me” is ticked at sign-in |

All of them are technically necessary for sign-in and forms. Guests who only read pages still receive the session and XSRF cookies, because Laravel starts a session on every web request.

## Browser storage

`sessionStorage` (cleared when the tab is closed) keeps the scroll position of the navigation tree and the chosen search scope. Syntadox uses no `localStorage` and no tracking.

## Stored in the database

| Data | Where | When |
| --- | --- | --- |
| Name, email, password hash | host `users` table | Accounts created through the installer, `syntadox:user` or **Users** |
| Password reset tokens | `password_reset_tokens` | When a reset email is requested |
| User ID, user name (`name`, else `email`), action and date | `doc_page_logs` | On save, publish or discard in the editor |
| Pages, translations, versions | `doc_*` tables | Content written in the editor |

How much of the editing log is kept depends on `logging.level`: `off` stores nothing, `last` keeps only the latest action per translation, `actions` (default) keeps every action without content, `full` also stores title and Markdown snapshots. Entries are removed together with their page. `logging.user_name_fields` picks which user fields are copied into the log.

Uploaded images are stored on the configured disk. Syntadox does not log IP addresses or search terms. Your web server and Laravel's own logs may do so.

## External requests

By default the browser loads these assets from **cdn.jsdelivr.net**, which receives the visitor's IP address:

| Asset | Loaded for | Config |
| --- | --- | --- |
| EasyMDE (editor) | Signed-in users in the editor | `SYNTADOX_EASYMDE_CSS`, `SYNTADOX_EASYMDE_JS` |
| highlight.js (code highlighting) | Every reader of a page with code blocks | `code.highlight.css_url`, `code.highlight.js_url`, or `code.highlight.enabled` = `false` |

To avoid third-party requests, download these files into `public/` and point the config at the local URLs.

## Email

Password reset emails are sent through the host application's mailer when `SYNTADOX_AUTH_PASSWORD_RESET_EMAIL=true`. They contain the recipient's address and a reset link.
