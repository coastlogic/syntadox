# Deployment

## Release checks

- Migrations run in order
- Guests can read public versions and cannot open the editor
- Save, preview, publish and discard work
- Draft browsing (`?draft=1`) requires sign-in
- Images are not deleted while still referenced
- Language fallback works
- Search stays inside area/version/locale
- Mobile nav and print output are usable

Back up the database **and** documentation image storage.

## Shared hosting without Artisan on the server

Prepare the app locally (`composer install`, `php artisan migrate`, config) and upload the **whole** application. Point the domain at Laravel's `public` directory.

Need at least:

```text
app/
bootstrap/
config/
public/
storage/
vendor/
```

If Syntadox is a Composer `path` package locally, `vendor/coastlogic/syntadox` may be a symlink. Upload a real copy of the package, not a broken link.

> [!WARNING]
> Do not move `public/index.php` out of `public` to match the host layout. Change the document root instead.
