=== A11y Baseline ===
Contributors: edevsh
Tags: accessibility, wcag, wp-cli, ci, a11y
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Accessibility checks for WP-CLI and CI. Record existing issues in a baseline, then fail builds only when new issues appear.

== Description ==

A11y Baseline adds a `wp a11y scan` command for developers and agencies. It fetches your pages, checks the HTML for common accessibility problems and compares the result with a baseline file you commit to your repository. Old issues do not block you; new ones do.

* No browser, no external service, no tracking. Pages are fetched by your own site and checked locally.
* No admin screens or overlays.
* Exit code 1 when new issues are found, so it works in any CI system.

Checks in this version:

* `html-lang` – the page has no `lang` attribute.
* `img-alt` – images and image buttons without an `alt` attribute.
* `link-name` – links without an accessible name.
* `button-name` – buttons without an accessible name.
* `form-label` – form fields without a label.
* `heading-order` – heading levels that skip (h2 to h4). This is a best practice, not a WCAG requirement; turn it off with `--skip=heading-order`.
* `duplicate-id` – repeated `id` values that a label or ARIA attribute refers to.
* `frame-title` – iframes without a title.

Automated checks find only part of all accessibility problems. Use them together with manual testing.

== Installation ==

1. Install and activate the plugin.
2. Run `wp a11y scan` in the site directory.

== Frequently Asked Questions ==

= How do I use it in CI? =

Run `wp a11y scan --baseline=a11y-baseline.json --update-baseline` once and commit the file. In CI run `wp a11y scan --baseline=a11y-baseline.json`. The command exits with code 1 when there are new issues and 2 when it could not scan any page (for example, the site is not reachable from the CI machine).

= How do I scan only some pages? =

Use `--page=<url>` with one URL or a comma-separated list. (`--url` is a WP-CLI global parameter and is not passed to the command.)

= Does it work on local sites with self-signed certificates? =

Yes, add `--insecure`.

== Changelog ==

= Unreleased =
* Other plugins can add output formats with the `a11y_baseline_formatters` filter (see README).
* An unknown `--format` now lists the available formats.
* `--report=<format>:<file>` writes extra report files from the same scan, e.g. `json:issues.json`.

= 0.1.0 =
* First version: eight checks, baseline file, table, JSON and count output.
* `--page` selects single pages (`--url` is a WP-CLI global parameter).
* `--skip=<rules>` turns off rules, for example `heading-order`.
* Exit code 2 when the scan fails or no page could be scanned.
* `duplicate-id` reports only ids that labels or ARIA attributes refer to.
* Baselines ignore `?ver=` asset versions and numbered generated class names.
