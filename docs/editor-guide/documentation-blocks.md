# Notes, tips, warnings & details

Syntadox adds `::` blocks on top of Markdown. Colors and icons come from `syntadox.blocks` in config, not from each page. Choose the **semantic** type.

| Type | Opening line | Close |
| --- | --- | --- |
| Note | `::note` or `::note Optional title` | a line containing only `::` |
| Tip | `::tip` | `::` |
| Info | `::info` | `::` |
| Warning | `::warning` | `::` |
| Details | `::details Optional title` | `::` |
| Vertical gap | `::space` (single line, no close) | — |

The body between the opening and closing lines is normal Markdown (lists, code, nested blocks).

## Note

```md
::note
Extra context that is not required to finish the task.
::
```

## Tip

```md
::tip Keyboard shortcut
Use tips for shortcuts and optional advice.
::
```

## Info

```md
::info Availability
Publish is available to every signed-in user.
::
```

## Warning

```md
::warning Data loss
**Discard draft** throws away unpublished work. **Delete page** cannot be undone.
::
```

## Collapsible details

```md
::details Troubleshooting

1. Check `storage/logs/laravel.log`.
2. Confirm the docs database connection.
3. Confirm the user is signed in.

::
```

Use details for long examples, optional background, or advanced config. Do not hide steps every reader must see.

## Spacing

Normal headings and paragraphs already create rhythm. `::space` inserts a theme-controlled gap. Use it rarely.

```md
::space
```

```md
::note
Do not pick colors in Markdown. If a callout looks wrong, change `syntadox.blocks` in the host config.
::
```
