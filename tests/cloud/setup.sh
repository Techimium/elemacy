#!/bin/bash
# Installs everything the tests need: system tools, WordPress, plugins, themes and dependencies.
# Made for a fresh cloud machine. Whatever is already there is left alone, so it is safe to run again.
set -euo pipefail
source "$(dirname "$0")/env.sh"

as_root() {
    if [ "$(id -u)" = 0 ]; then "$@"; else sudo "$@"; fi
}

can_become_root() {
    [ "$(id -u)" = 0 ] || sudo -n true 2>/dev/null
}

install_system_packages() {
    local packages=()
    command -v php >/dev/null || packages+=(php-cli)
    command -v composer >/dev/null || packages+=(composer)
    for extension in mysqli dom mbstring curl zip; do
        if ! command -v php >/dev/null || ! php -m | grep -qix "$extension"; then
            case "$extension" in
                mysqli) packages+=(php-mysql) ;;
                dom) packages+=(php-xml) ;;
                *) packages+=("php-$extension") ;;
            esac
        fi
    done
    # The private test database needs MySQL 8. Installing it replaces a MariaDB server.
    if ! command -v mysqld >/dev/null || mysqld --version | grep -qi mariadb; then
        packages+=(mysql-server)
    fi
    command -v mysql >/dev/null || packages+=(mysql-client)
    command -v svn >/dev/null || packages+=(subversion)
    for tool in rsync zip unzip python3 curl; do
        command -v "$tool" >/dev/null || packages+=("$tool")
    done

    [ "${#packages[@]}" -gt 0 ] || return 0
    if ! can_become_root; then
        echo "Install these yourself, the checks that need them will not run: ${packages[*]}"
        return 0
    fi
    echo "Installing: ${packages[*]}"
    as_root apt-get update -qq
    as_root env DEBIAN_FRONTEND=noninteractive apt-get install -y -qq "${packages[@]}" >/dev/null
}

install_wp_cli() {
    command -v wp >/dev/null && return
    mkdir -p "$cache/bin"
    curl -fsSL -o "$cache/bin/wp" \
        "https://github.com/wp-cli/wp-cli/releases/download/v$wp_cli_version/wp-cli-$wp_cli_version.phar"
    chmod +x "$cache/bin/wp"
}

# Unpacks a zip from downloads.wordpress.org to "destination", which appears only when complete.
fetch() {
    local path="$1" destination="$2"
    [ -d "$destination" ] && return
    local work
    work="$(mktemp -d)"
    echo "Downloading $path"
    curl -fsSL -o "$work/archive.zip" "https://downloads.wordpress.org/$path"
    unzip -q "$work/archive.zip" -d "$work/unpacked"
    mkdir -p "$(dirname "$destination")"
    mv "$work/unpacked"/* "$destination"
    rm -rf "$work"
}

download_sources() {
    fetch "release/wordpress-$wordpress_version-no-content.zip" "$wordpress_dir"
    fetch "plugin/elementor.$elementor_version.zip" "$wordpress_dir/wp-content/plugins/elementor"
    fetch "theme/$block_theme.zip" "$wordpress_dir/wp-content/themes/${block_theme%%.*}"
    fetch "plugin/advanced-custom-fields.$acf_version.zip" "$acf_free_dir"
    fetch "plugin/plugin-check.latest-stable.zip" "$plugin_check_dir"
    for theme in "${themes[@]}"; do
        fetch "theme/$theme.zip" "$themes_dir/${theme%%.*}"
    done
}

install_dependencies() {
    local repositories=("$free_dir")
    if has_pro; then repositories+=("$pro_dir"); fi

    for repository in "${repositories[@]}"; do
        composer install --working-dir="$repository" --no-interaction --prefer-dist --quiet
        npm ci --prefix "$repository/tests/e2e" --silent
        npm ci --prefix "$repository/src-react" --silent
    done
}

install_system_packages
install_wp_cli
download_sources
install_dependencies

has_pro || echo "elemacy-pro is not next to elemacy: Pro tests will be skipped."
echo "Ready. Run: bash $free_dir/tests/run-all.sh"
