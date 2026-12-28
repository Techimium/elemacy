<?php

namespace Elemacy\Modules\CustomCss\Services;

use Elemacy\Support\Utils;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Loads the custom CSS editor script in the Elementor editor.
 *
 * @since 1.0.0
 */
class FrontendAssets
{
    /**
     * Hooks the script loading into the Elementor editor.
     *
     * @since 1.0.0
     */
    public function __construct()
    {
        add_action('elementor/editor/after_enqueue_scripts', [$this, 'register_assets']);
    }

    /**
     * Register (not necessarily enqueue) frontend styles/scripts.
     * Widgets can declare dependencies by handle to keep loading tight and conflict‑free.
     *
     * @since 1.0.0
     */
    public function register_assets(): void
    {
        wp_enqueue_script(
            'elemacy-custom-css-editor',
            Utils::get_plugin_url('src/Modules/CustomCss/assets/js/custom-css.js'),
            ['jquery', 'elementor-editor'],
            ELEMACY_VERSION,
            true
        );
    }
}
