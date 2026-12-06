# Syntadox

Syntadox is an open-source Laravel package for product documentation: one documentation project with versions, languages and Markdown pages.

This manual is the package reference. It lives in the repository as Markdown and is not stored in your documentation database, so your installation contains only the documentation you write yourself.

> [!IMPORTANT]
> **Two guides**
>
> Use the **Developer Guide** to install, configure and secure the package.
>
> Use the **Editor Guide** to set up the project, create versions and pages, and write Markdown.

## What you can do

- One documentation project with several versions
- Languages with fallback
- Hierarchical pages with drag-and-drop order
- Draft, preview, discard and publish
- Markdown tables, code, images and documentation blocks
- Contextual search
- Footer links to your own imprint and privacy policy
- Branding and replaceable Blade views

Published documentation is public. Everyone who can sign in may edit, publish and manage users. There are no roles.

## Default URLs

| Surface | Default path |
| --- | --- |
| Public docs | `/docs` |
| Editor | `/docs/editor` |
| Users | `/docs/users` |
| GUI installer | `/docs/install` |

The prefix is `syntadox.route_prefix` (default `docs`).

## Start here

1. Developers: [Developer Guide → Installation](developer-guide/installation.md)
2. Authors: [Editor Guide → Using the editor](editor-guide/editor-overview.md)
3. Markdown: [Editor Guide → Headings](editor-guide/headings.md) and the pages after it

## Guides

- [Developer Guide](developer-guide/README.md)
- [Editor Guide](editor-guide/README.md)
