# Project, versions & URLs

Documentation is a small hierarchy.

| Level | Purpose |
| --- | --- |
| Area | Fixed container, set in config (`area.slug`), not shown in the UI |
| Product | The documented project |
| Version | A release of that project |
| Page | Language-independent tree node and URL key |
| Translation | Title and Markdown for one locale |

The open-source edition hosts **one documentation project**. Internally that is one area with one product; the area is created automatically and is not editable in the UI. Versions and translations are unlimited. The area and product slugs appear in every URL, so links keep working if the project later moves to an edition with several areas or products.

## URL shape

The canonical page URL includes version and language:

```text
/{prefix}/{area}/{product}/{version}/{locale}/{page}
```

Example:

```text
/docs/public/syntadox/1.0/en/overview
```

You can omit version and language. Syntadox fills in the **current public version** and the **host locale** when that locale is configured, otherwise `syntadox.default_locale`:

```text
/docs/public/syntadox/overview
```

That redirects to the canonical URL. Useful from the host app or other sites. A complete URL (with version and locale) is left as-is.

You can also pin a version and still omit the language:

```text
/docs/public/syntadox/1.0/overview
```

Do not use a page key that is also a locale code (`en`, `de`, …). Those segments stay language switchers.

| Form | Example | What happens |
| --- | --- | --- |
| Incomplete | `/docs/public/syntadox/deployment` | Current public version + host/default language |
| Version only | `/docs/public/syntadox/1.0/deployment` | That version + host/default language |
| Complete | `/docs/public/syntadox/1.0/en/deployment` | Exactly that version and language. Not rewritten. |

Incomplete and complete links are different. Use incomplete links from the host app when the reader should always see the current docs. Use a complete URL only when you must pin a release or a language.

Authors: see [Editor Guide → Links](../editor-guide/links.md).

Changing a product slug, version slug or page key changes URLs. The editor warns before those edits. Incomplete links still need the correct **page key**.

## Version flags

| Flag | Meaning |
| --- | --- |
| Current (`is_current`) | Preferred version when one must be chosen |
| Public (`is_public`) | Reachable on public routes |

A version can be current and still private while you prepare the next release. `is_public` does **not** turn draft browsing on or off.

How to create and rename these in the UI is in [Editor Guide → Project & versions](../editor-guide/creating-structure.md).
