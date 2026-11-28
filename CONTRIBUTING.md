# Contributing

Thanks for helping make AI citability tooling open and honest.

## Ground rules

- No secrets. `.env` is gitignored; use `.env.example` to document variables.
- No fabricated numbers. A missing score stays `not measured`.
- No employer or client code, names or data.
- Keep PHP 7.4 compatibility (no typed properties, no `match`, no `str_contains`).

## Development

```sh
php -l seo-studio-wp.php
php tests/run.php
```

Add a test for every behaviour change. Tests use minimal WordPress stubs plus
recorded fixtures; no live API calls.

## Commit style

Small conventional commits: `feat:`, `fix:`, `test:`, `docs:`, `ci:`.

## Good first issues

- Add a settings field for the number of recent posts shown in `llms.txt`.
- Add `WebSite` JSON-LD type with `SearchAction` where supported.
- Expand the crawler list with a documented source for each new agent.
- Add a Bangla alias field to the FAQ settings screen.
- Add a unit test for an empty `llms.txt` section list.

## License

By contributing you agree that your work is licensed GPL-2.0-or-later.
