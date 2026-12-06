# Images

Images are normal Markdown plus an optional width suffix.

```md
![Database settings](/docs/media/syntadox/example.png)

![Screenshot](/docs/media/syntadox/example.png){width=50%}

![Screenshot](/docs/media/syntadox/example.png){width=640px}
```

Always set meaningful alt text.

## In the editor

Depending on the browser you can:

- upload through the editor
- paste a screenshot
- drag and drop a file

In preview, select an image and drag the resize handle. Syntadox writes `{width=...}` into the source.

Crop screenshots to the relevant UI and omit secrets. Keep the surrounding text complete enough that a later UI tweak does not make the page useless.
