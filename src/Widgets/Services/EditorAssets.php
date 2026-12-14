<?php

namespace Elemacy\Widgets\Services;

use Elemacy\Support\Brand;
use Elemacy\Support\Utils;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Loads the widget styles used inside the Elementor editor.
 *
 * @since 1.0.0
 */
class EditorAssets
{
    /**
     * Hooks the editor styles into Elementor.
     *
     * @since 1.0.0
     */
    public function __construct()
    {
        add_action('elementor/editor/after_enqueue_styles', [$this, 'enqueue_editor_styles']);
    }

    /**
     * Enqueues the editor stylesheet and passes it the brand mark.
     *
     * @since 1.0.0
     */
    public function enqueue_editor_styles(): void
    {
        wp_enqueue_style(
            'elemacy-widgets-editor',
            Utils::get_plugin_url('src/Widgets/assets/css/editor.css'),
            [],
            ELEMACY_VERSION
        );
        wp_add_inline_style(
            'elemacy-widgets-editor',
            ':root { --elemacy-brand-mark: url("' . Brand::data_uri() . '"); }'
        );
    }
}
