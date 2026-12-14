<?php
namespace Elemacy\Modules\DynamicTags\Tags\Base;

use Elemacy\Modules\DynamicTags\Support\VisitorText;
use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dynamic tag that outputs the document title of the current page.
 *
 * @since 1.0.0
 */
class PageTitle extends Tag
{
    /**
     * Returns the Page Title tag's name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-page-title';
    }

    /**
     * Returns the Page Title tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('Page Title', 'elemacy');
    }

    /**
     * Returns the panel group of the Page Title tag.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the value categories of the Page Title tag.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::TEXT_CATEGORY];
    }

    /**
     * Prints the document title of the current page.
     *
     * @since 1.0.0
     */
    public function render()
    {
        // On a search page the title contains the visitor's search term.
        echo VisitorText::without_shortcodes(wp_kses_post(wp_get_document_title())); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped here; the helper only encodes square brackets.
    }
}
