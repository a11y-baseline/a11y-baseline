# A11y Baseline

Accessibility checks for WordPress in WP-CLI and CI. Record existing issues in a baseline and fail only on new ones.

```bash
wp a11y scan                                                    # scan home + 50 latest pages/posts
wp a11y scan --page=https://example.test/contact/               # one page (not --url: WP-CLI global)
wp a11y scan --baseline=a11y-baseline.json --update-baseline    # record current issues
wp a11y scan --baseline=a11y-baseline.json                      # exit 1 only on new issues
wp a11y scan --format=json
```

Exit status: `0` no new issues, `1` new issues, `2` error or no page could be scanned.

## Development

Written test-first. Core logic (`Scanner`, rules, `Baseline`, `Runner`, `Report`) has no WordPress dependency and is unit tested; `src/WordPress` and `src/Cli` are thin adapters.

```bash
composer install
composer test

# Local WordPress (needs Docker and Node)
npx @wordpress/env start
npx @wordpress/env run cli wp a11y scan
```

## Layout

- `src/Scanner.php`, `src/Rules/*` – HTML checks.
- `src/Baseline.php` – fingerprint-based baseline (host-independent paths, whitespace-insensitive).
- `src/Runner.php` – fetches URLs and scans HTML responses.
- `src/Cli/ScanCommand.php` – `wp a11y scan`.
- `src/WordPress/*` – WordPress HTTP API fetcher and URL collection.

License: GPL-2.0-or-later.
