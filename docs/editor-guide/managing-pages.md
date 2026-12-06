# Pages

Pages form the left-hand tree. Order is independent of the translated title. The URL uses the language-independent **page key**.

## Create a page

**+ New page** (Pages / Page menu, depending on layout). Choose:

- Title (for the current language)
- Parent (top level or under another page)
- Position (beginning, end, or after a sibling)

The new page starts as a draft in the current locale.

## Reorder

Drag pages in the left tree to nest or reorder them. The public nav follows that tree.

## Page menu (current page only)

| Action | What it does |
| --- | --- |
| Move page | Change parent and position |
| Change URL key | Language-independent URL segment |
| Hide / show in navigation | Hidden pages stay reachable by direct URL; a hidden parent hides its children from the nav |
| Delete page | Permanent. Blocked if the page has children or is the last page in the version |

Product and version names are **not** in the Page menu; use the product and version menus.

## Linking to a page

See **Links** for the three documentation link types. Short version:

- Inside the docs: `[Deployment](./deployment)`
- From the host app, always current: `[Deployment](/docs/public/syntadox/deployment)`
- Pinned version and language: `[Deployment](/docs/public/syntadox/1.0/en/deployment)`

> [!WARNING]
> If you change a **page key**, update links that used the old key.
