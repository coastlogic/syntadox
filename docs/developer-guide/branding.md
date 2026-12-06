# Branding & templates

## Config first

```php
'branding' => [
    'name' => 'Acme Docs',
    'logo' => '/images/logo.svg',
    'logo_alt' => 'Acme',
    'logo_height' => '30px',
    'accent' => '#0078d7',
    'accent_hover' => '#006cbe',
    'accent_soft' => '#e8f3fc',
    'accent_text' => '#005a9e',
],
```

Accent colors apply to the default header, active nav, TOC, focus rings and primary buttons.

## Replace Blade views

Only when structure must differ:

```php
'views' => [
    'header' => 'syntadox.header',
],
```

Replaceable public pieces include header, project name, version/language switchers, navigation, TOC, previous/next and footer. The **editor** uses a separate header so those links stay on editor routes.

```powershell
php artisan vendor:publish --tag=syntadox-header
php artisan vendor:publish --tag=syntadox-public-templates
```

CSS is served from the package by default. Publish assets only if you customize the stylesheets.

> [!TIP]
> Replace templates after branding config is not enough. A custom header without `data-docs-sticky-header` has no sticky offset for the TOC.
