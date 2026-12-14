<?php

namespace Elemacy\Modules\ThemeBuilder\Documents;

defined('ABSPATH') || exit;

use Elementor\Core\DocumentTypes\PageBase;

/**
 * Elementor document for 404 templates. A not-found page has no post or query
 * to preview against, so it is a plain page document: Page Layout, Body Style
 * and Hide Title, like the other content locations, without Preview Settings.
 *
 * @since 1.0.0
 */
class NotFoundDocument extends PageBase
{
    /**
     * Returns the Elementor document type of 404 templates.
     *
     * @since 1.0.0
     */
    public static function get_type()
    {
        return 'elemacy_404';
    }

    /**
     * Returns the 404 document's name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy_404';
    }

    /**
     * Returns the 404 document's title.
     *
     * @since 1.0.0
     */
    public static function get_title()
    {
        return esc_html__('404 Page', 'elemacy');
    }

    /**
     * Returns the 404 document's plural title.
     *
     * @since 1.0.0
     */
    public static function get_plural_title()
    {
        return esc_html__('404 Pages', 'elemacy');
    }

    /**
     * Returns the 404 document's properties, kept out of Elementor's library.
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
