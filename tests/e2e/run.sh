#!/usr/bin/env bash
# End-to-end test against a real WordPress (SQLite, PHP built-in server). Used by CI.
# Usage: tests/e2e/run.sh  (needs php with pdo_sqlite, curl, unzip)
set -euo pipefail

REPO="$(cd "$(dirname "$0")/../.." && pwd)"
WORK="${E2E_DIR:-$(mktemp -d)}"
SITE="$WORK/site"
URL="http://127.0.0.1:8089"
WP_CLI_VERSION="2.12.0"

mkdir -p "$SITE"
curl -sSfLo "$WORK/wp-cli.phar" "https://github.com/wp-cli/wp-cli/releases/download/v${WP_CLI_VERSION}/wp-cli-${WP_CLI_VERSION}.phar"
wp() { php "$WORK/wp-cli.phar" --path="$SITE" "$@"; }

wp core download --quiet
curl -sSfLo "$WORK/sqlite.zip" https://downloads.wordpress.org/plugin/sqlite-database-integration.latest-stable.zip
unzip -q "$WORK/sqlite.zip" -d "$SITE/wp-content/plugins"
SQLITE_DIR="$SITE/wp-content/plugins/sqlite-database-integration"
sed -e "s#{SQLITE_IMPLEMENTATION_FOLDER_PATH}#$SQLITE_DIR#" -e "s#{SQLITE_PLUGIN}#sqlite-database-integration/load.php#" \
	"$SQLITE_DIR/db.copy" > "$SITE/wp-content/db.php"

wp config create --dbname=wp --dbuser=wp --dbpass=wp --skip-check --quiet
wp core install --url="$URL" --title=E2E --admin_user=admin --admin_password=admin --admin_email=admin@example.com --skip-email --quiet
# wp_install() guesses siteurl and home from the CLI paths (".../site"); set the real URL.
wp option update siteurl "$URL" --quiet
wp option update home "$URL" --quiet
ln -s "$REPO" "$SITE/wp-content/plugins/a11y-baseline"
mkdir -p "$SITE/wp-content/mu-plugins"
cp "$REPO/tests/e2e/fixture-formatter.php" "$SITE/wp-content/mu-plugins/"
wp plugin activate a11y-baseline --quiet

PAGE_ID="$(wp post create --post_type=page --post_status=publish --post_title=E2E --post_content='<img src="/missing-alt.png">' --porcelain)"
PAGE="$URL/?page_id=$PAGE_ID"

# Several workers: the admin scan loads the site's own pages while it handles a request.
PHP_CLI_SERVER_WORKERS=4 php -S 127.0.0.1:8089 -t "$SITE" > "$WORK/server.log" 2>&1 &
SERVER=$!
trap 'kill $SERVER 2>/dev/null || true' EXIT
for _ in $(seq 1 50); do curl -sf -o /dev/null "$URL/" && break; sleep 0.2; done

fail() { echo "FAIL: $*" >&2; exit 1; }
cd "$WORK"

# 1. An image without alt is a new issue: exit 1.
set +e; out="$(wp a11y scan --page="$PAGE" --format=count)"; code=$?; set -e
[ "$code" = 1 ] || fail "count scan exit $code, expected 1"
[ "$out" -ge 1 ] || fail "count scan found '$out' issues"
echo "ok 1 - new issue found, exit 1"

# 2. A formatter registered by another plugin, plus --report files from the same scan.
set +e; out="$(wp a11y scan --page="$PAGE" --format=e2e --report=json:issues.json,e2e:e2e.txt)"; code=$?; set -e
[ "$code" = 1 ] || fail "e2e scan exit $code"
echo "$out" | grep -q '^E2E new=[1-9][0-9]* known=0 pages=1$' || fail "e2e stdout: $out"
grep -q '"rule":"img-alt"' issues.json || fail "issues.json: $(cat issues.json)"
grep -q '^E2E new=' e2e.txt || fail "e2e.txt: $(cat e2e.txt)"
echo "ok 2 - filter formatter and --report files"

# 3. Baseline: record, then nothing is new.
wp a11y scan --page="$PAGE" --baseline=baseline.json --update-baseline --quiet
out="$(wp a11y scan --page="$PAGE" --baseline=baseline.json --format=e2e)" || fail "baseline scan failed"
echo "$out" | grep -q '^E2E new=0 known=[1-9]' || fail "baseline e2e: $out"
echo "ok 3 - baseline hides known issues, exit 0"

# 4. Unknown formats are rejected with exit 2.
set +e; wp a11y scan --page="$PAGE" --format=nope 2> err.txt; code=$?; set -e
[ "$code" = 2 ] || fail "unknown format exit $code"
grep -q 'Available formats: table, json, count, e2e' err.txt || fail "unknown format message: $(cat err.txt)"
echo "ok 4 - unknown format, exit 2"

# 5. Admin screen: log in, run a scan, save the baseline, rescan, download the baseline.
# Pages are checked with here-strings: `grep -q` stops reading early, which pipefail would count as a failure.
JAR="$WORK/cookies.txt"
web() { curl -sS -L -b "$JAR" -c "$JAR" "$@"; }
nonce_for() { tr -s '[:space:]' ' ' | grep -o "value=\"$1\"> <input type=\"hidden\" id=\"_wpnonce\" name=\"_wpnonce\" value=\"[0-9a-f]*\"" | sed 's/.*value="\([0-9a-f]*\)"$/\1/' || true; }
ADMIN="$URL/wp-admin/tools.php?page=a11y-baseline"

# Log in as admin with auth cookies made by WordPress itself (no login form, so no cookie-check round trip).
wp eval '
$exp = time() + 3600;
printf( "127.0.0.1\tFALSE\t/\tFALSE\t%d\t%s\t%s\n", $exp, AUTH_COOKIE, wp_generate_auth_cookie( 1, $exp, "auth" ) );
printf( "127.0.0.1\tFALSE\t/\tFALSE\t%d\t%s\t%s\n", $exp, LOGGED_IN_COOKIE, wp_generate_auth_cookie( 1, $exp, "logged_in" ) );
' > "$JAR"
page="$(web "$ADMIN")"
grep -q '<h1>Accessibility Scan</h1>' <<< "$page" || fail "admin page: $(curl -sS -o /dev/null -D - -b "$JAR" "$ADMIN" | head -5) siteurl=$(wp option get siteurl)"
plugins="$(web "$URL/wp-admin/plugins.php")"
grep -q 'tools.php?page=a11y-baseline' <<< "$plugins" || fail "no Scan link on the plugins screen"
scan_nonce="$(echo "$page" | nonce_for a11y_baseline_scan)"
[ -n "$scan_nonce" ] || fail "no scan nonce"
grep -q 'id="a11y-baseline-admin-js-after"' <<< "$page" || fail "no confirmation script on the admin page"
grep -q 'This cannot be undone.' <<< "$page" || fail "no confirmation message on the admin page"
if grep -q 'id="a11y-baseline-admin-js-after"' <<< "$plugins"; then fail "confirmation script loaded outside the plugin page"; fi
echo "ok 5 - admin page and plugins screen link"

page="$(web -D "$WORK/scan-headers.txt" --data-urlencode action=a11y_baseline_scan --data-urlencode _wpnonce="$scan_nonce" --data-urlencode limit=5 "$URL/wp-admin/admin-post.php")"
grep -q 'Scan finished.' <<< "$page" || cat "$WORK/scan-headers.txt" >&2
grep -q 'Scan finished.' <<< "$page" || fail "scan notice: $(sed -e 's/<[^>]*>/ /g' <<< "$page" | tr -s '[:space:]' ' ' | head -c 1500)"
grep -Eq '[1-9][0-9]* new issue\(s\), 0 known, [1-9] page\(s\) scanned' <<< "$page" || fail "scan summary: $(echo "$page" | grep -o '[0-9]* new issue[^<]*')"
grep -q 'missing-alt.png' <<< "$page" || fail "img-alt issue not listed"
wp option get a11y_baseline_last_scan --format=json > admin-scan.json
grep -q "<a href=\"$URL/?page_id=$PAGE_ID\">" <<< "$page" || fail "issue row does not link to the scanned page URL: $(grep -o '<td><a href="[^"]*"' <<< "$page" | head -3)"
echo "ok 6 - admin scan lists new issues"

accept_nonce="$(echo "$page" | nonce_for a11y_baseline_accept)"
[ -n "$accept_nonce" ] || fail "no accept nonce"
page="$(web --data-urlencode action=a11y_baseline_accept --data-urlencode _wpnonce="$accept_nonce" "$URL/wp-admin/admin-post.php")"
grep -q 'Baseline saved.' <<< "$page" || fail "accept notice"
scan_nonce="$(echo "$page" | nonce_for a11y_baseline_scan)"
page="$(web --data-urlencode action=a11y_baseline_scan --data-urlencode _wpnonce="$scan_nonce" --data-urlencode limit=5 "$URL/wp-admin/admin-post.php")"
grep -Eq '0 new issue\(s\), [1-9][0-9]* known' <<< "$page" || fail "rescan summary: $(echo "$page" | grep -o '[0-9]* new issue[^<]*')"
grep -q 'No new issues since the baseline.' <<< "$page" || fail "rescan message"
echo "ok 7 - saved baseline hides known issues in the admin"

# Saving a scan of fewer pages must keep the saved issues of the pages it did not check.
page="$(web --data-urlencode action=a11y_baseline_scan --data-urlencode _wpnonce="$scan_nonce" --data-urlencode limit=1 "$URL/wp-admin/admin-post.php")"
grep -Eq '1 page\(s\) scanned' <<< "$page" || fail "one-page scan: $(echo "$page" | grep -o '[0-9]* new issue[^<]*')"
page="$(web --data-urlencode action=a11y_baseline_accept --data-urlencode _wpnonce="$accept_nonce" "$URL/wp-admin/admin-post.php")"
grep -q 'Baseline saved.' <<< "$page" || fail "accept after one-page scan"
page="$(web --data-urlencode action=a11y_baseline_scan --data-urlencode _wpnonce="$scan_nonce" --data-urlencode limit=5 "$URL/wp-admin/admin-post.php")"
grep -Eq '0 new issue\(s\), [1-9][0-9]* known' <<< "$page" || fail "issues of unchecked pages lost: $(echo "$page" | grep -o '[0-9]* new issue[^<]*')"
echo "ok 7b - saving a smaller scan keeps the other pages' issues"

download="$(echo "$page" | grep -o 'href="[^"]*action=a11y_baseline_download[^"]*"' | sed -e 's/^href="//' -e 's/"$//' -e 's/&#038;/\&/g' -e 's/&amp;/\&/g')"
web -o admin-baseline.json "$download"
php -r 'exit(json_decode(file_get_contents("admin-baseline.json"), true)["version"] === 1 ? 0 : 1);' || fail "download: $(head -c 200 admin-baseline.json)"
out="$(wp a11y scan --page="$PAGE" --baseline=admin-baseline.json --format=e2e)" || fail "CLI with the downloaded baseline failed: $out
downloaded: $(cat admin-baseline.json)
admin scan: $(cat admin-scan.json)
CLI baseline: $(wp a11y scan --page="$PAGE" --baseline=cli-baseline.json --update-baseline --quiet; cat cli-baseline.json)
CLI issues: $(wp a11y scan --page="$PAGE" --format=json || true)"
echo "$out" | grep -q '^E2E new=0 known=[1-9]' || fail "CLI with downloaded baseline: $out"
echo "ok 8 - downloaded baseline works with wp a11y scan"

code="$(curl -s -o /dev/null -w '%{http_code}' --data-urlencode action=a11y_baseline_reset "$URL/wp-admin/admin-post.php")"
[ "$code" != 200 ] || [ -n "$(wp option get a11y_baseline_baseline 2>/dev/null)" ] || fail "reset without login or nonce worked"
code="$(web -o /dev/null -w '%{http_code}' --data-urlencode action=a11y_baseline_reset --data-urlencode _wpnonce=bad "$URL/wp-admin/admin-post.php")"
[ "$code" = 403 ] || fail "reset with a bad nonce gave HTTP $code"
wp option get a11y_baseline_baseline > /dev/null || fail "baseline gone after rejected resets"
echo "ok 9 - baseline actions need a logged-in admin and a nonce"
