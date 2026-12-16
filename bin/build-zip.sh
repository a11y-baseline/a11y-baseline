#!/usr/bin/env bash
# Builds the wordpress.org submission zip from committed files only.
# Usage: bin/build-zip.sh [output-dir]   Prints the zip path.
set -euo pipefail

REPO="$(cd "$(dirname "$0")/.." && pwd)"
OUT="$(mkdir -p "${1:-$REPO/dist}" && cd "${1:-$REPO/dist}" && pwd)"
VERSION="$(git -C "$REPO" show HEAD:a11y-baseline.php | sed -n 's/^ \* Version: *//p')"
ZIP="$OUT/a11y-baseline.$VERSION.zip"
STAGE="$(mktemp -d)"
trap 'rm -rf "$STAGE"' EXIT

# Only what the plugin needs at runtime. Committed files only, so local leftovers never ship.
git -C "$REPO" archive --format=tar --prefix=a11y-baseline/ HEAD -- a11y-baseline.php uninstall.php readme.txt src | tar -x -C "$STAGE"

rm -f "$ZIP"
(cd "$STAGE" && zip -qrX "$ZIP" a11y-baseline)
echo "$ZIP"
