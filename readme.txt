=== A11y Baseline ===
Contributors: edevsh
Tags: accessibility, accessibility checker, wcag, a11y, audit
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.3.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Scan your pages for accessibility problems from wp-admin, WP-CLI or CI. Save known issues as a baseline and see only new ones.

== Description ==

A11y Baseline checks the HTML of your pages for common accessibility problems and remembers the issues you already know about, so each new scan shows only what has changed.

**In wp-admin:** go to Tools > Accessibility Scan and press Run scan. The plugin scans your home page and your most recently changed pages and posts and lists each problem with the page, the element and what is wrong. Press "Save these issues as the baseline" and the next scans show only new problems, for example after you install a theme update or a new plugin, or an editor adds content.

**In WP-CLI and CI:** the `wp a11y scan` command does the same from the command line and exits with code 1 when new issues appear, so it can block a deployment. You can download the baseline from the admin screen and commit it to your repository.

* No browser, no external service, no tracking. Pages are fetched by your own site and checked locally.
* Nothing is added to your front end: no overlays, widgets or scripts.
* Only administrators can run scans and see results.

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
2. Go to Tools > Accessibility Scan and press Run scan.
3. Optional: run `wp a11y scan` in the site directory, or in CI.

== Frequently Asked Questions ==

= The admin scan says pages could not be scanned =

The scan loads your pages through your own server. Some hosts block a site from loading itself; ask your host to allow it, or run `wp a11y scan` with WP-CLI instead.

= How do I use it in CI? =

You need a baseline file. Either save a baseline on Tools > Accessibility Scan and press "Download baseline JSON", or run `wp a11y scan --baseline=a11y-baseline.json --update-baseline` once. Commit the file as `a11y-baseline.json`. In CI run `wp a11y scan --baseline=a11y-baseline.json`. The command exits with code 1 when there are new issues and 2 when it could not scan any page (for example, the site is not reachable from the CI machine).

= How do I scan only some pages? =

Use `--page=<url>` with one URL or a comma-separated list. (`--url` is a WP-CLI global parameter and is not passed to the command.)

= Does it work on local sites with self-signed certificates? =

Yes, add `--insecure`.

== Screenshots ==

1. Tools > Accessibility Scan with the new issues of the last scan.

== Changelog ==

= 0.3.1 =
* Plugin files do nothing when they are requested directly instead of through WordPress.

= 0.3.0 =
* New admin screen, Tools > Accessibility Scan: run a scan, see new issues, save them as a baseline and download the baseline for CI.
* Uninstalling the plugin removes its saved options.

= 0.2.0 =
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
