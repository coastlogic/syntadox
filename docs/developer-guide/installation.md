# Installation

## Requirements

| Component | Requirement |
| --- | --- |
| PHP | 8.3 or newer |
| Laravel | 12.x or 13.x |
| CommonMark | 2.7 or newer |
| PHP DOM | Required |

The package uses Laravel's database, routing, views, sessions, cache and filesystem.

## Composer

```powershell
composer require coastlogic/syntadox
```

## Two setup paths

### A. Documentation-only app (GUI installer)

If the Laravel app has **no users yet**, open:

```text
/docs/install
```

The wizard:

1. Writes database (and optional SMTP) settings to `.env`
2. Runs pending migrations, including package tables
3. Stores whether Syntadox owns login (`SYNTADOX_AUTH`)
4. Enables password-reset email only when SMTP is chosen
5. Creates the first user
6. Writes `storage/app/syntadox.installed`

After that the installer returns 404. Host apps that already have users never see it.

Disable it explicitly:

```env
SYNTADOX_INSTALL=false
```

### B. Existing Laravel app (CLI)

```powershell
php artisan migrate
php artisan syntadox:user docs@example.com --name="Docs Admin"
```

`syntadox:user` creates or updates a row in the host `users` table. That user can sign in and edit.

Skip the command when the host already has users.

## Demo content (optional)

To look around before writing your own documentation, fill a **test** installation with sample pages:

```powershell
php artisan db:seed --class="Syntadox\Docs\Database\Seeders\DemoSeeder"
```

> [!WARNING]
> The open-source edition hosts one documentation project. The demo creates it, so you cannot create your own afterwards. Delete it in the editor (project menu → **Delete documentation…**) before you start, or seed only a throwaway database.

## Open the app

| Who | Where |
| --- | --- |
| Login   | `/docs/login` |
| Readers | `/docs` |
| Editors | `/docs/editor` |
| Empty database | Editor start screen → **Create project** |

> [!WARNING]
> **Before production**
>
> Every signed-in user may edit and publish. Confirm who can sign in, where images are stored, and which versions are public.
