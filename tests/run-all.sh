#!/bin/bash
# Runs the project's checks the same way on a computer or a cloud machine. Needs tests/cloud/setup.sh once.
#
#   tests/run-all.sh [fast] [integration] [browser] [journeys] [package]   (default: all of them)
#
# Prints one line per check and the end of the log for a failed one; full logs are kept.
# Paid plugins are used when these point at their folders: ELEMACY_ACF_PRO, ELEMACY_ELEMENTOR_PRO.
set -uo pipefail
source "$(dirname "$0")/cloud/env.sh"

logs="$(mktemp -d "${TMPDIR:-/tmp}/elemacy-run-XXXXXX")"
# Every test site this run creates lives here, so even a half-built one gets removed.
sites="$logs/sites"
mkdir -p "$sites"
failed=()
passed=0

check() {
    local name="$1"
    shift
    local log="$logs/${name//[^a-zA-Z0-9]/-}.log"
    local started=$SECONDS
    if "$@" >"$log" 2>&1; then
        passed=$((passed + 1))
        echo "PASS  $name ($((SECONDS - started))s)"
        grep '^SKIP' "$log" | sed 's/^/      /'
        return 0
    else
        failed+=("$name")
        echo "FAIL  $name ($((SECONDS - started))s) - $log"
        tail -n 15 "$log" | sed 's/^/      /'
        return 1
    fi
}

in_dir() {
    local directory="$1"
    shift
    (cd "$directory" && "$@")
}

lint_php() {
    find "$1" \( -name vendor -o -name node_modules \) -prune -o -name '*.php' -print0 |
        xargs -0 -n1 -P4 php -l >/dev/null
}

create_site() {
    # A private mysqld needs MySQL's --initialize-insecure, which MariaDB lacks. With
    # ELEMACY_TEST_DB_USER set, the site gets its own database on that server instead.
    local options=(--wordpress-source "$wordpress_dir")
    [ -n "${ELEMACY_TEST_DB_USER:-}" ] || options+=(--private-mysql)
    for theme in "${themes[@]}"; do
        local name="${theme%%.*}"
        if [ "$name" = hello-elementor ]; then
            options+=(--hello-elementor-theme "$themes_dir/$name")
        else
            options+=(--theme "$themes_dir/$name")
        fi
    done
    if has_pro; then options+=(--with-pro); fi
    options+=(--acf-plugin "${ELEMACY_ACF_PRO:-$acf_free_dir}")

    local output
    output="$(TMPDIR="$sites" python3 "$free_dir/tests/integration/setup.py" "${options[@]}" "$@")" || {
        echo "$output"
        return 1
    }
    ELEMACY_TEST_ENV="$(grep -m1 '^ELEMACY_TEST_ENV=' <<<"$output" | cut -d= -f2)"
    export ELEMACY_TEST_ENV
}

remove_site() {
    for directory in "$sites"/elemacy-integration-*; do
        [ -d "$directory" ] || continue
        mysqladmin --no-defaults --socket="$directory/mysql.sock" --user=root shutdown 2>/dev/null ||
            kill "$(cat "$directory/mysql.pid" 2>/dev/null)" 2>/dev/null
        if [ -n "${ELEMACY_TEST_DB_USER:-}" ] && [ -f "$directory/environment.json" ]; then
            local database
            database="$(python3 -c 'import json,sys; print(json.load(open(sys.argv[1]))["database"])' "$directory/environment.json")"
            MYSQL_PWD="${ELEMACY_TEST_DB_PASSWORD:-}" mysql --no-defaults --user="$ELEMACY_TEST_DB_USER" \
                ${ELEMACY_TEST_DB_SOCKET:+--socket="$ELEMACY_TEST_DB_SOCKET"} \
                -e "DROP DATABASE IF EXISTS \`$database\`" 2>/dev/null
        fi
        rm -rf "$directory"
    done
    unset ELEMACY_TEST_ENV
}

# The release step builds into build/, where your real release files may be. They are moved out of
# the way first and put back, whatever happens.
release_repositories() {
    echo "$free_dir"
    if has_pro; then echo "$pro_dir"; fi
}

keep_build_folders() {
    release_repositories | while read -r repository; do
        [ -d "$repository/build" ] || mkdir "$repository/build"
        mv "$repository/build" "$logs/kept-build-$(basename "$repository")"
    done
}

restore_build_folders() {
    release_repositories | while read -r repository; do
        local kept
        kept="$logs/kept-build-$(basename "$repository")"
        [ -d "$kept" ] || continue
        rm -rf "$repository/build"
        mv "$kept" "$repository/build"
    done
}

clean_up() {
    remove_site
    restore_build_folders
}
trap clean_up EXIT

with_site() {
    local group="$1"
    shift
    if create_site "$@" >"$logs/site-$group.log" 2>&1; then
        "run_${group}_checks"
    else
        failed+=("test site for $group")
        echo "FAIL  test site for $group - $logs/site-$group.log"
        tail -n 15 "$logs/site-$group.log" | sed 's/^/      /'
    fi
    remove_site
}

run_fast() {
    check "PHP syntax (Free)" lint_php "$free_dir"
    check "Coding standards (Free)" in_dir "$free_dir" vendor/bin/phpcs -q
    check "Unit tests (Free)" php "$free_dir/tests/php/run.php"
    check "Architecture" php "$free_dir/tests/architecture/check.php"
    check "Release gate" in_dir "$free_dir" python3 tests/release/verify-package-test.py
    if command -v svn >/dev/null; then
        check "SVN deployment" in_dir "$free_dir" python3 tests/release/deploy-wordpress-test.py
    else
        echo "SKIP  SVN deployment (needs subversion)"
    fi
    check "Admin app lint" npm run lint --prefix "$free_dir/src-react"
    check "Admin app build" npm run build --prefix "$free_dir/src-react"
    check "Popup engine in browser (Free)" npm test --prefix "$free_dir/tests/e2e"
    has_pro || return 0
    check "PHP syntax (Pro)" lint_php "$pro_dir"
    check "Coding standards (Pro)" in_dir "$pro_dir" vendor/bin/phpcs -q
    check "Unit tests (Pro)" in_dir "$pro_dir" php tests/php/run.php
    check "Release endpoints (Pro)" in_dir "$pro_dir" python3 tests/release/verify-endpoints-test.py
    check "Admin app build (Pro)" npm run build --prefix "$pro_dir/src-react"
    check "Admin loader (Pro)" in_dir "$pro_dir" node tests/js/run-loader.mjs
    check "Admin contract build (Free)" npm run build:contract --prefix "$free_dir/src-react"
    check "Admin contract pin (Pro)" in_dir "$pro_dir" node src-react/scripts/verify-contract-pin.mjs --free "$free_dir"
    check "Popup engine in browser (Pro)" in_dir "$pro_dir/tests/e2e" node run-popups-pro.mjs
}

run_integration_checks() {
    local options=()
    [ -n "${ELEMACY_ACF_PRO:-}" ] || options+=(--exclude-group requires-acf-pro)
    check "Integration suite" php "$free_dir/tests/integration/run.php" "${options[@]}"
}

run_browser_checks() {
    local runners=(run-builders run-popup-assets run-loop-pagination run-current-query-pagination
        run-current-query-editor run-loop-load-more run-loop-load-more-editor run-nested-repeater-load-more
        run-post-widgets run-form-submissions run-editor-template-styles run-search-overlay run-responsive-settings
        run-topbar-prerender run-nav-menu)
    if has_pro; then runners+=(run-admin-contract); fi
    for runner in "${runners[@]}"; do
        check "Browser: $runner" in_dir "$free_dir/tests/e2e" node "$runner.mjs"
    done

    # This runner rewrites a tracked file, so put back whatever was there before.
    local tracked="$free_dir/tests/e2e/elementor-lifecycle.js"
    cp "$tracked" "$logs/elementor-lifecycle.js"
    check "Browser: run-elementor-lifecycle" in_dir "$free_dir/tests/e2e" node run-elementor-lifecycle.mjs
    cp "$logs/elementor-lifecycle.js" "$tracked"
}

run_journeys_checks() {
    local options=()
    has_pro || options+=(--grep-invert @pro)
    check "Journeys" in_dir "$free_dir/tests/e2e" node run-journeys.mjs "--output=$logs/journeys" "${options[@]}"
}

run_nav_menu_parity_checks() {
    check "Browser: run-nav-menu-parity" in_dir "$free_dir/tests/e2e" node run-nav-menu-parity.mjs
}

build_packages() {
    npm run build:zip --prefix "$free_dir/src-react" &&
        python3 "$free_dir/src-react/scripts/verify-package.py" "$free_dir"/build/elemacy-*.zip || return 1
    has_pro || return 0
    npm run build:zip --prefix "$pro_dir/src-react" &&
        python3 "$pro_dir/src-react/scripts/verify-package.py" "$pro_dir"/build/elemacy-pro-*.zip
}

# Errors fail the release; warnings are only reported.
plugin_check() {
    local wordpress report="$logs/plugin-check.txt"
    wordpress="$(dirname "$ELEMACY_TEST_ENV")/wordpress"
    cp -r "$plugin_check_dir" "$wordpress/wp-content/plugins/plugin-check" || return 1
    wp --path="$wordpress" --allow-root plugin activate plugin-check || return 1
    # Run from the site: a folder named "elemacy" in the current one would be checked instead.
    in_dir "$wordpress" wp --allow-root plugin check elemacy --format=table | tee "$report"
    ! grep -qP '^\d+\t\d+\tERROR\t' "$report"
}

run_package_checks() {
    check "WordPress.org Plugin Check" plugin_check
    check "Integration suite on the built zips" php "$free_dir/tests/integration/run.php" --exclude-group requires-acf-pro
}

run_package() {
    keep_build_folders
    # The release gate only packages committed code.
    if ! check "Release zips" build_packages; then
        restore_build_folders
        return
    fi
    local options=(--free-zip "$(ls "$free_dir"/build/elemacy-*.zip 2>/dev/null | head -1)")
    if has_pro; then options+=(--pro-zip "$(ls "$pro_dir"/build/elemacy-pro-*.zip 2>/dev/null | head -1)"); fi
    with_site package "${options[@]}"
    restore_build_folders
}

if [ ! -f "$wordpress_dir/wp-includes/version.php" ]; then
    echo "Test sources are missing. Run: bash $free_dir/tests/cloud/setup.sh"
    exit 2
fi

groups=("$@")
if [ "${#groups[@]}" -eq 0 ] || [ "${groups[0]}" = all ]; then
    groups=(fast integration browser journeys package)
fi

for group in "${groups[@]}"; do
    echo "== $group"
    case "$group" in
        fast) run_fast ;;
        integration) with_site integration ;;
        browser)
            with_site browser
            if [ -n "${ELEMACY_ELEMENTOR_PRO:-}" ]; then
                with_site nav_menu_parity --elementor-pro-plugin "$ELEMACY_ELEMENTOR_PRO"
            else
                echo "SKIP  Browser: run-nav-menu-parity (needs ELEMACY_ELEMENTOR_PRO)"
            fi
            ;;
        journeys) with_site journeys ;;
        package) run_package ;;
        *)
            echo "Unknown group: $group"
            exit 2
            ;;
    esac
done

echo "== $passed passed, ${#failed[@]} failed. Logs: $logs"
[ -n "${ELEMACY_ACF_PRO:-}" ] || echo "Not covered without ACF Pro: tests that need repeater or gallery fields."
has_pro || echo "Not covered without elemacy-pro next to elemacy: all Pro tests."
[ "${#failed[@]}" -eq 0 ]
