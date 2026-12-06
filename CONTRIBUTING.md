# Contributing

Thanks for helping improve Syntadox.

## Development setup

```bash
git clone <your fork>
cd syntadox
composer install
composer test
```

The tests run against an in-memory SQLite database using [Orchestra Testbench](https://packages.tools/testbench), so no Laravel application is needed.

## Pull requests

- Open an issue first for larger changes, so we can agree on the approach.
- Add or update tests for behaviour changes.
- Run `composer format` (Laravel Pint) before committing.
- Keep pull requests focused on one change.
- Describe user-visible changes in `CHANGELOG.md` under **Unreleased**.

## Conventions

- Database migrations do not use foreign-key constraints. Store related ids as indexed `unsignedBigInteger` columns.
- Config is read from the `syntadox.*` namespace.
- UI strings live in `lang/en` and `lang/de`. Add new keys to both.
