<?php

namespace Elemacy\Modules\CustomCss\Services;

defined('ABSPATH') || exit;

use Elemacy\Support\Utils;

/**
 * Loads the custom CSS editor script in the Elementor editor.
 *
 * @since 1.0.0
 */
class EditorAssets
{
    /**
     * Hooks the script loading into the Elementor editor.
     *
     * @since 1.0.0
     */
    public function __construct()
    {
        add_action('elementor/editor/after_enqueue_scripts', [$this, 'enqueue_assets']);
    }

    /**
     * Enqueues the script that adds the Custom CSS control's editor behaviour.
     *
     * @since 1.0.0
     */
    public function enqueue_assets(): void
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
