# Search

The public header search stays inside the current **area** and **version**. It can include matching products in that context. The requested locale is preferred; fallback-locale hits are labelled.

Normal public search uses **published** translations only. While browsing with `?draft=1`, search uses the effective draft title/content.

## Query rules

Terms are combined with `AND`. They do not have to be adjacent and may be split between title and body.

```text
database username
```

Minimum term length and maximum term count are configurable. No external search engine is required.

## Custom search driver

The default `sql` driver uses `LIKE` queries. To plug in an indexed engine, implement `Syntadox\Docs\Contracts\DocumentationSearchDriver` and register it:

```env
SYNTADOX_SEARCH_DRIVER=custom
SYNTADOX_SEARCH_CLASS="App\Search\MyDocumentationSearch"
```

The driver's index is written on publish and when a version is made current. Rebuild it once with:

```terminal
php artisan syntadox:search-sync
```

Searching within the draft view always uses SQL.
