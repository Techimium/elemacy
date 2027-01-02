<?php

namespace Elemacy\Modules\Popups\Services;

defined('ABSPATH') || exit;

use Elemacy\Support\Utils;

/**
 * Registers (but does not enqueue) the popup frontend engine script/style.
 *
 * @since 1.0.0
 */
class PopupFrontendAssets
{
    /**
     * Hooks popup asset registration into front-end script loading.
     *
     * @since 1.0.0
     */
    public function __construct()
    {
        add_action('wp_enqueue_scripts', [$this, 'register_assets']);
    }

    /**
     * Registers the popup engine script and popup stylesheet.
     *
     * @since 1.0.0
     */
    public function register_assets(): void
    {
        wp_register_script(
            'elemacy-popups-engine',
            Utils::get_plugin_url('src/Modules/Popups/assets/js/engine.js'),
            ['jquery', 'elemacy-elementor-lifecycle'],
            ELEMACY_VERSION,
            true
        );

        wp_register_style(
            'elemacy-popups',
            Utils::get_plugin_url('src/Modules/Popups/assets/css/popups.css'),
            ['elemacy-core'],
            ELEMACY_VERSION
        );
    }
}
