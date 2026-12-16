#!/usr/bin/env bash
# Checks the wordpress.org submission zip built by bin/build-zip.sh.
# Usage: tests/package/run.sh
set -euo pipefail

REPO="$(cd "$(dirname "$0")/../.." && pwd)"
OUT="$(mktemp -d)"
trap 'rm -rf "$OUT"' EXIT
fail() { echo "FAIL: $*" >&2; exit 1; }

[ -x "$REPO/bin/build-zip.sh" ] || fail "bin/build-zip.sh is missing or not executable"
ZIP="$("$REPO/bin/build-zip.sh" "$OUT")"
[ -f "$ZIP" ] || fail "build-zip.sh printed '$ZIP', not a file"

VERSION="$(sed -n 's/^ \* Version: *//p' "$REPO/a11y-baseline.php")"
[ "$(basename "$ZIP")" = "a11y-baseline.$VERSION.zip" ] || fail "zip name $(basename "$ZIP")"

size=$(stat -c %s "$ZIP")
[ "$size" -lt 10485760 ] || fail "zip is $size bytes, wordpress.org allows 10 MB"
echo "ok 1 - zip under 10 MB ($size bytes)"

files="$(unzip -Z1 "$ZIP")"
echo "$files" | grep -v '^a11y-baseline/' && fail "files outside the a11y-baseline/ folder"
for f in a11y-baseline.php uninstall.php readme.txt src/Cli/ScanCommand.php src/Admin/ScanPage.php; do
	echo "$files" | grep -qx "a11y-baseline/$f" || fail "missing $f"
done
echo "ok 2 - one top folder with the plugin files"

# Dev files and hidden files must not ship (Plugin Check flags hidden and application files).
bad="$(echo "$files" | grep -E '/(\.[^/]+|tests/|vendor/|node_modules/|bin/|composer\.(json|lock)|phpcs\.xml\.dist|phpunit\.xml\.dist|README\.md)' || true)"
[ -z "$bad" ] || fail "dev files in zip: $bad"
echo "ok 3 - no dev or hidden files"

# Plugin code is PHP only; nothing executable that is fetched or bundled from elsewhere.
other="$(echo "$files" | grep -vE '/$|\.php$|/readme\.txt$' || true)"
[ -z "$other" ] || fail "unexpected files: $other"
echo "ok 4 - only PHP files and readme.txt"

# Every PHP file in the zip parses.
tmp="$OUT/x"; mkdir -p "$tmp"; unzip -q "$ZIP" -d "$tmp"
find "$tmp" -name '*.php' -print0 | xargs -0 -n1 php -l > /dev/null || fail "php -l"
echo "ok 5 - PHP files parse"
