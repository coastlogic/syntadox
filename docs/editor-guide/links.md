# Links

Documentation links are not all the same. Pick the form that matches where the click starts and whether version and language must stay flexible.

| Kind | Markdown | Version | Language |
| --- | --- | --- | --- |
| Inside the docs | `[Deployment](./deployment)` | Current page's version | Current page's language |
| From outside, **incomplete** | `[Deployment](/docs/public/syntadox/deployment)` | Current *public* version | Host locale, else `syntadox.default_locale` |
| From outside, **complete** | `[Deployment](/docs/public/syntadox/1.0/en/deployment)` | Pinned (`1.0`) | Pinned (`en`) |
| Other website | `[Laravel](https://laravel.com)` | — | — |

Incomplete and complete **external** docs links are different. Leaving out version and language is not a shorter spelling of the full URL. It changes the meaning.

## Inside this documentation

Use the toolbar **Link documentation page**, or type the page key:

```md
[Deployment](./deployment)
```

Rendered: [Deployment](./deployment)

The browser stays on the same area, product, version and language. A reader on `/docs/public/syntadox/2.0/de/managing-pages` opens `/docs/public/syntadox/2.0/de/deployment`.

You do not type `/docs/...` here.

## Link with area and product
```md
[Link text](/area-slug/product-slug/page)
```
With version, language and anchor:
```md
[Link text](/area-slug/product-slug/1.0/page)

[Link text](/area-slug/product-slug/1.0/en/page)

[Link text](/area-slug/product-slug/1.0/en/page#anchor)
```
If the link has no version, the current version is used.

## From outside (host app, email, another site)

These links start **outside** the documentation, so there is no “current page” version or language. You choose one of two docs URL shapes.

### Incomplete — no version, no language

```md
[Deployment](/docs/public/syntadox/deployment)
```

Rendered: [Deployment](/docs/public/syntadox/deployment)

Syntadox redirects to the **current public version** and the **host locale** when that locale is listed in `syntadox.locales`, otherwise `syntadox.default_locale`.

Use this when the host website should always open “the live docs” in the site language:

- header/footer on the product site
- in-app help
- newsletters that must not go stale when you publish 2.0

You can pin a version and still omit the language:

```md
[Deployment](/docs/public/syntadox/1.0/deployment)
```

That stays on 1.0, but still picks host/default language.

### Complete — version and language in the URL

```md
[Deployment](/docs/public/syntadox/1.0/en/deployment)
```

Rendered: [Deployment](/docs/public/syntadox/1.0/en/deployment)

This is **not** rewritten. The reader always gets version `1.0` and locale `en`, even if the host is German and 2.0 is current.

Use this when the destination must not move:

- a changelog that describes 1.0 behaviour
- a support ticket or bug report
- a permalink you stored in another system

If you copy a complete URL from the browser address bar, you get this pinned form.

> [!WARNING]
> **Do not mix them up**
>
> `/docs/public/syntadox/deployment` follows current version and host language.
>
> `/docs/public/syntadox/1.0/en/deployment` is frozen.
>
> Putting version and language in the path is what makes a link complete. Anything shorter is incomplete and will be filled in.

## Other websites

```md
[Laravel](https://laravel.com)
```

Rendered: [Laravel](https://laravel.com)

These never follow documentation version or language.

## Page keys

Every docs link still needs the **page key** (`deployment`), not the nav title. Do not use a key that is also a locale code (`en`, `de`).
