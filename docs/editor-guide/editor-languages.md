# Languages

Locales are listed in `syntadox.locales`. The page **tree** is shared; titles and bodies are per translation.

If a locale is missing, Syntadox can show **fallback** content (labelled) and offer **Create translation from fallback**. That copy starts as a draft.

## Suggested workflow

1. Switch to the target language.
2. Create the translation from fallback if needed.
3. Translate title and body.
4. Leave commands, config keys and code identifiers in the original form unless the product itself is localized.
5. Preview, save, publish.

Editor **chrome** (menus, buttons) follows `syntadox.ui_locale` or `APP_LOCALE`, not the content locale in the URL.
