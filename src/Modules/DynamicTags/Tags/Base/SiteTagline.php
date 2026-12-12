<?php
namespace Elemacy\Modules\DynamicTags\Tags\Base;

use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

/**
 * Dynamic tag that outputs the site tagline.
 *
 * @since 1.0.0
 */
class SiteTagline extends Tag
{
    /**
     * Returns the Site Tagline tag's name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-site-tagline';
    }

    /**
     * Returns the Site Tagline tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('Site Tagline', 'elemacy');
    }

    /**
     * Returns the panel group of the Site Tagline tag.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the value categories of the Site Tagline tag.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::TEXT_CATEGORY];
    }

    /**
     * Prints the site tagline.
     *
     * @since 1.0.0
     */
    public function render()
    {
        echo wp_kses_post(get_bloginfo('description'));
    }
}
