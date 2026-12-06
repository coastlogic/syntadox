# Using the editor

Open `/docs/editor`. Guests are sent to package login when package auth is on, otherwise they get 403 from the host.

The toolbar has three view modes. The choice is stored in the session.

| Mode | Purpose |
| --- | --- |
| Editor | Markdown only |
| Split | Source and server-rendered preview |
| Preview | Preview only |

Preview uses the **same renderer** as the public site (tables, callouts, code, images). Depending on config it updates live, on blur, or only when you refresh.

## Actions

| Action | Effect |
| --- | --- |
| **Save draft** | Stores title and Markdown as draft. Public page unchanged. |
| **Publish** | Writes the current form to the published translation and clears the draft. Saving first is not required. |
| **Discard draft** | Drops unpublished work. If nothing was ever published, the translation is removed. |

The editor shows whether you are on published content, a saved draft, or a never-published translation. With logging enabled it can show who last changed the page.

Unsaved-change warnings can be turned on in config. Keyboard shortcuts for save and publish are optional.

> [!TIP]
> **Split mode**
>
> Use Split while learning Markdown so source and result stay visible together.
