# Project & versions

## Create the project (empty database)

`/docs` is 404 until the project exists. `/docs/editor` shows a start screen.

1. Click **Create project**.
2. Enter the project name (for example `Acme App`). The slug is generated from it unless you set one.
3. Confirm. Syntadox creates the project with a first **version** and a **draft page** so you can write immediately.

> [!IMPORTANT]
> **One project**
>
> The open-source edition hosts one documentation project. Once it exists, you cannot create another one. Use versions and translations to organise the content.

## Project

In the editor header, open the **project** name:

- **Rename project…** changes the label and the optional slug (the slug is a URL segment).
- **Delete documentation…** removes the project with all versions, pages, translations and images. It asks for confirmation and cannot be undone. Afterwards the start screen appears again.

## Versions

Open the **version** name:

- **Rename version…** — label and optional slug
- **+ New version** — by default **copies** an existing version (page tree, translations and drafts). Images stay shared. Internal links that contain the old version slug are rewritten. Choose **Start empty** only when you want a blank first page.

You do not set a “first page title” when copying; the copy already has pages.

A version can be **private** (`is_public` off): visible in the editor, 404 on public routes. Making it public does not enable draft browsing.

## Public header

The public header shows the project name and the version switcher. With a single version, hide the switcher in config (`header.show_version` set to `false` or `auto`).

> [!WARNING]
> **URL changes**
>
> Renaming a **slug** (not just the display name) changes every URL under that project or version. External links are not redirected.
