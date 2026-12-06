# Codeblocks

Fenced blocks take a language after the opening fence. Highlighting and a **Copy** button are applied when enabled.

~~~md
```php
$user = User::query()->find(1);
```

```javascript
const user = await loadUser();
```

```sql
SELECT *
FROM users
WHERE id = 1;
```

```powershell
php artisan migrate
```

~~~

```php
$user = User::query()->find(1);
```

```javascript
const user = await loadUser();
```

```sql
SELECT *
FROM users
WHERE id = 1;
```

```powershell
php artisan migrate
```

Always set the language when you know it.

Package-specific blocks (`::tip`, `::warning`, …) are on the next page.

> [!NOTE]
> A line break in the source is not automatically a new paragraph. Use a blank line.
