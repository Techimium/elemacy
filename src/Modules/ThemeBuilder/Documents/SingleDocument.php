<?php

namespace Elemacy\Modules\ThemeBuilder\Documents;

defined('ABSPATH') || exit;

use Elemacy\Elementor\Documents\SinglePostPreviewDocument;

/**
 * Elementor document for Single templates. A single template renders one post
 * of its matched type, so it previews against a single real post chosen in
 * Preview Settings.
 *
 * @since 1.0.0
 */
class SingleDocument extends SinglePostPreviewDocument
{
    /**
     * Returns the Elementor document type of Single templates.
     *
     * @since 1.0.0
     */
    public static function get_type()
    {
        return 'elemacy_single';
    }

    /**
     * Returns the Single document's name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy_single';
    }

    /**
     * Returns the Single document's title.
     *
     * @since 1.0.0
     */
    public static function get_title()
    {
        return esc_html__('Single', 'elemacy');
    }

    /**
     * Returns the Single document's plural title.
     *
     * @since 1.0.0
     */
    public static function get_plural_title()
    {
        return esc_html__('Singles', 'elemacy');
    }

    /**
     * Returns the Single document's properties, kept out of Elementor's library.
     *
     * @since 1.0.0
     */
    public static function get_properties()
    {
        $properties = parent::get_properties();

        $properties['support_kit']     = true;
        $properties['show_in_library'] = false;
        $properties['admin_tab_group'] = '';

        return $properties;
    }
}
