<?php

namespace Elemacy\Support;

defined('ABSPATH') || exit;

/**
 * Small helpers for plugin paths, names and environment checks.
 *
 * @since 1.0.0
 */
class Utils
{
    /**
     * Checks whether Elemacy Pro is loaded.
     *
     * @since 1.0.0
     */
    public static function is_pro_active(): bool
    {
        return defined('ELEMACY_PRO_VERSION');
    }

    /**
     * Checks whether the current admin screen is the Elemacy page.
     *
     * @since 1.0.0
     */
    public static function is_plugin_page()
    {
        $page = isset($_GET['page']) ? sanitize_key($_GET['page']) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

        return is_admin() && isset($page) && $page === 'elemacy';
    }

    /**
     * Get plugin URL
     *
     * @since 1.0.0
     *
     * @param string $path
     * @return string
     */
    public static function get_plugin_url($path = '')
    {
        return ELEMACY_URL . $path;
    }

    /**
     * Get plugin path
     *
     * @since 1.0.0
     *
     * @param string $path
     * @return string
     */
    public static function get_plugin_path($path = '')
    {
        return ELEMACY_PATH . $path;
    }

    /**
     * Get the prefix for the plugin.
     *
     * @since 1.0.0
     *
     * @param string $name
     * @return string
     */
    public static function with_prefix($name)
    {
        return 'elemacy_' . $name;
    }
}
