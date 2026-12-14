<?php

namespace Elemacy\Modules\ThemeBuilder\Documents;

defined('ABSPATH') || exit;

/**
 * Elementor document for Header templates.
 *
 * @since 1.0.0
 */
class HeaderDocument extends ChromeDocument
{
    /**
     * Returns the Elementor document type of Header templates.
     *
     * @since 1.0.0
     */
    public static function get_type()
    {
        return 'elemacy_header';
    }

    /**
     * Returns the Header document's name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy_header';
    }

    /**
     * Returns the Header document's title.
     *
     * @since 1.0.0
     */
    public static function get_title()
    {
        return esc_html__('Header', 'elemacy');
    }

    /**
     * Returns the Header document's plural title.
     *
     * @since 1.0.0
     */
    public static function get_plural_title()
    {
        return esc_html__('Headers', 'elemacy');
    }

    /**
     * Returns the header side this document fills.
     *
     * @since 1.0.0
     */
    public static function get_side(): string
    {
        return 'header';
    }
}
