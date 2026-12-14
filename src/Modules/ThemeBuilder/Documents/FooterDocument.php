<?php

namespace Elemacy\Modules\ThemeBuilder\Documents;

defined('ABSPATH') || exit;

/**
 * Elementor document for Footer templates.
 *
 * @since 1.0.0
 */
class FooterDocument extends ChromeDocument
{
    /**
     * Returns the Elementor document type of Footer templates.
     *
     * @since 1.0.0
     */
    public static function get_type()
    {
        return 'elemacy_footer';
    }

    /**
     * Returns the Footer document's name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy_footer';
    }

    /**
     * Returns the Footer document's title.
     *
     * @since 1.0.0
     */
    public static function get_title()
    {
        return esc_html__('Footer', 'elemacy');
    }

    /**
     * Returns the Footer document's plural title.
     *
     * @since 1.0.0
     */
    public static function get_plural_title()
    {
        return esc_html__('Footers', 'elemacy');
    }

    /**
     * Returns the footer side this document fills.
     *
     * @since 1.0.0
     */
    public static function get_side(): string
    {
        return 'footer';
    }
}
