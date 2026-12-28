# Versions and locations shared by setup.sh and run-all.sh. Source it, don't run it.

free_dir="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
pro_dir="$free_dir/../elemacy-pro"
cache="${ELEMACY_TEST_CACHE:-$HOME/.cache/elemacy-test}"

wordpress_version=7.2
elementor_version=4.4.4
acf_version=6.8.9
wp_cli_version=2.12.0
# The set CI installs; see .github/workflows/ci.yml.
themes=(generatepress.3.6.1 kadence.1.5.2 neve.4.2.16 oceanwp.4.2.7 blocksy.2.1.60 storefront.4.6.2
    twentytwentyone.2.9 twentytwenty.3.2 hestia.3.3.8 sydney.2.72 zakra.4.3.3 hello-elementor.3.5.1)
block_theme=twentytwentyfive.1.5

wordpress_dir="$cache/wordpress-$wordpress_version"
themes_dir="$cache/themes"
acf_free_dir="$cache/plugins/advanced-custom-fields"
plugin_check_dir="$cache/plugins/plugin-check"

# /tmp is often held in memory, so test sites and browser traces go to disk. Ubuntu lets MySQL
# write to /var/tmp, but not to most other folders.
export TMPDIR="${TMPDIR:-/var/tmp}"
export PATH="$cache/bin:$PATH"
export COMPOSER_ALLOW_SUPERUSER=1
# Cloud machines run as root; WP-CLI refuses that unless told otherwise.
if [ "$(id -u)" = 0 ]; then
    export WP_CLI_ALLOW_ROOT=1
fi
# Cloud machines ship Chrome; elsewhere Playwright finds its own browser.
if [ -z "${ELEMACY_CHROMIUM:-}" ] && [ -n "${CHROME_PATH:-}" ]; then
    export ELEMACY_CHROMIUM="$CHROME_PATH"
fi

has_pro() {
    [ -f "$pro_dir/elemacy-pro.php" ]
}
