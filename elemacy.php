<?php
/**
 * Plugin Name: Elemacy
 * Plugin URI: https://elemacy.com
 * Description: Build headers, popups, forms and dynamic content with one free Elementor addon. Includes Theme Builder, Loop Grid, ACF tools and Custom CSS.
 * Version: 1.0.0
 * Author: Techimium
 * Author URI: https://techimium.com
 * Text Domain: elemacy
 * Domain Path: /languages
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 6.8
 * Requires PHP: 7.4
 * Requires Plugins: elementor
 * Elementor tested up to: 4.3.5
 *
 * Requires Elementor 3.35.9 or higher (see Elemacy\Core\CompatibilityChecker::
 * MIN_ELEMENTOR_VERSION and F/docs/ELEMENTOR-COMPATIBILITY.md) — the WordPress
 * plugin header format has no native version-constrained equivalent of
 * "Requires Plugins" above, so this is enforced at runtime instead.
 */

use Elemacy\Core\Elemacy;

if (!defined('ABSPATH')) {
    exit;
}

if (!defined('ELEMACY_ENV')) {
    /**
     * Environment the plugin runs in, production unless defined earlier.
     *
     * @since 1.0.0
     */
    define('ELEMACY_ENV', 'production');
}

if (!defined('ELEMACY_VITE_DEV_SERVER')) {
    /**
     * URL of the Vite development server used for admin assets in development.
     *
     * @since 1.0.0
     */
    define('ELEMACY_VITE_DEV_SERVER', 'http://localhost:5173');
}

/**
 * Holds the current version of Elemacy.
 *
 * @since 1.0.0
 */
define('ELEMACY_VERSION', '1.0.0');
/**
 * Holds the absolute path of the Elemacy main plugin file.
 *
 * @since 1.0.0
 */
define('ELEMACY_FILE', __FILE__);
/**
 * Holds the Elemacy plugin basename used by WordPress to identify it.
 *
 * @since 1.0.0
 */
define('ELEMACY_PLUGIN_BASE', plugin_basename(ELEMACY_FILE));
/**
 * Holds the absolute directory path of Elemacy, with a trailing slash.
 *
 * @since 1.0.0
 */
define('ELEMACY_PATH', plugin_dir_path(ELEMACY_FILE));
/**
 * Holds the base URL of the Elemacy plugin folder, with a trailing slash.
 *
 * @since 1.0.0
 */
define('ELEMACY_URL', plugin_dir_url(ELEMACY_FILE));

require_once __DIR__ . '/vendor/autoload.php';

Elemacy::boot();
