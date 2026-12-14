<?php
namespace Elemacy\Modules\DynamicTags\Tags\Base;

use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

/**
 * Dynamic tag that outputs the site title.
 *
 * @since 1.0.0
 */
class SiteTitle extends Tag
{
    /**
     * Returns the Site Title tag's name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-site-title';
    }

    /**
     * Returns the Site Title tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('Site Title', 'elemacy');
    }

    /**
     * Returns the panel group of the Site Title tag.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the value categories of the Site Title tag.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::TEXT_CATEGORY];
    }

    /**
     * Prints the site title.
     *
     * @since 1.0.0
     */
    public function render()
    {
        echo wp_kses_post(get_bloginfo());
    }
}
