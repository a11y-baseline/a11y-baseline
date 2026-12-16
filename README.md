# A11y Baseline

Accessibility checks for WordPress in wp-admin, WP-CLI and CI. Record existing issues in a baseline and see only new ones.

In wp-admin, go to **Tools > Accessibility Scan**: run a scan, save the issues as a baseline, and download the baseline as `a11y-baseline.json` for CI.

```bash
wp a11y scan                                                    # scan home + 50 latest pages/posts
wp a11y scan --page=https://example.test/contact/               # one page (not --url: WP-CLI global)
wp a11y scan --baseline=a11y-baseline.json --update-baseline    # record current issues
wp a11y scan --baseline=a11y-baseline.json                      # exit 1 only on new issues
wp a11y scan --format=json
wp a11y scan --baseline=a11y-baseline.json --report=json:issues.json   # also write files from the same scan
```

Exit status: `0` no new issues, `1` new issues, `2` error or no page could be scanned.

## Install

The plugin is under review on wordpress.org. Until it is listed there, install it from GitHub. It needs WordPress 6.4+ and PHP 7.4+; the command line part needs [WP-CLI](https://wp-cli.org/).

```bash
cd wp-content/plugins
git clone https://github.com/a11y-baseline/a11y-baseline.git
wp plugin activate a11y-baseline
wp a11y scan
```

## Use it in CI

1. Record the issues your site has today, once, and commit the file:
   ```bash
   wp a11y scan --baseline=a11y-baseline.json --update-baseline
   git add a11y-baseline.json && git commit -m "Accessibility baseline"
   ```
2. In any CI job that has a running WordPress site with WP-CLI, add a step:
   ```bash
   wp a11y scan --baseline=a11y-baseline.json
   ```
   The step fails (exit `1`) only when an issue is not in the baseline. Add `--report=json:issues.json` to keep the results as a build artifact.
3. When you fix old issues, run step 1 again so the baseline shrinks.

On GitHub, the [A11y Baseline for WordPress](https://github.com/marketplace/actions/a11y-baseline-for-wordpress) Action does all of this for a theme or plugin repository: it starts a throwaway WordPress site, scans it and annotates the pull request. It needs an A11y Baseline Pro license; see [a11y-baseline.edevsh.com](https://a11y-baseline.edevsh.com).

## Custom output formats

Other plugins can add `--format` values. Implement `A11yBaseline\Format\Formatter` and register it:

```php
add_filter( 'a11y_baseline_formatters', function ( array $formatters ) {
	$formatters[] = new My_Csv_Formatter(); // id() returns 'csv'
	return $formatters;
} );
```

```bash
wp a11y scan --baseline=a11y-baseline.json --format=csv > report.csv
```

`format()` receives a `ScanReport` (new issues, all issues, pages scanned, fetch errors) and returns a string that is written to standard output. The exit status is the same for every format. Built-in formats (`table`, `json`, `count`) cannot be replaced; invalid entries are skipped with a warning.

## Development

Written test-first. Core logic (`Scanner`, rules, `Baseline`, `Runner`, `Report`) has no WordPress dependency and is unit tested; `src/WordPress` and `src/Cli` are thin adapters.

```bash
composer install
composer test
tests/e2e/run.sh   # real WordPress on SQLite + PHP built-in server (needs network)

# Local WordPress (needs Docker and Node)
npx @wordpress/env start
npx @wordpress/env run cli wp a11y scan
```

## Layout

- `src/Scanner.php`, `src/Rules/*` – HTML checks.
- `src/Baseline.php` – fingerprint-based baseline (host-independent paths, whitespace-insensitive).
- `src/Runner.php` – fetches URLs and scans HTML responses.
- `src/Format/*` – `Formatter` contract and registry for formats added by other plugins.
- `src/Cli/ScanCommand.php` – `wp a11y scan`.
- `src/WordPress/*` – WordPress HTTP API fetcher and URL collection.

License: GPL-2.0-or-later.
