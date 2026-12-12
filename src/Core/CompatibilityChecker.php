<?php
namespace Elemacy\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Checks that a new enough Elementor is loaded before the plugin starts.
 *
 * @since 1.0.0
 */
class CompatibilityChecker
{
    /**
     * The oldest Elementor release the required fixtures have actually been
     * run against: the full real-WordPress integration suite, both real-
     * browser suites (popup hydration, AJAX Loop Grid pagination) and every
     * fast-harness check, all passing identically to the currently-tested
     * release below.
     *
     * @since 1.0.0
     */
    public const MIN_ELEMENTOR_VERSION = '3.35.9';

    /**
     * Stores the single shared checker.
     *
     * @since 1.0.0
     *
     * @var static
     */
    protected static $instance = null;

    /**
     * Returns the shared compatibility checker.
     *
     * @since 1.0.0
     */
    public static function instance(): self
    {
        if (static::$instance === null) {
            static::$instance = new static();
        }

        return static::$instance;
    }

    /**
     * Checks Elementor is loaded and recent enough, queuing a notice if not.
     *
     * @since 1.0.0
     */
    public function check()
    {
        if (!did_action('elementor/loaded')) {
            (new DependencyNotice('elementor', 'elementor/elementor.php', 'Elementor'))->register();
            return false;
        }

        if (defined('ELEMENTOR_VERSION') && version_compare(ELEMENTOR_VERSION, self::MIN_ELEMENTOR_VERSION, '<')) {
            add_action('admin_notices', [$this, 'admin_notice_outdated_elementor_version']);
            return false;
        }

        return true;
    }

    /**
     * Prints the admin notice for an Elementor version that is too old.
     *
     * @since 1.0.0
     */
    public function admin_notice_outdated_elementor_version()
    {
        $message = sprintf(
            /* translators: 1: required Elementor version, 2: installed Elementor version */
            __('Elemacy requires Elementor version %1$s or greater. You have version %2$s installed.', 'elemacy'),
            '<strong>' . esc_html(self::MIN_ELEMENTOR_VERSION) . '</strong>',
            '<strong>' . esc_html(defined('ELEMENTOR_VERSION') ? ELEMENTOR_VERSION : '?') . '</strong>'
        );

        printf('<div class="notice notice-error"><p>%s</p></div>', wp_kses_post($message));
    }
}
