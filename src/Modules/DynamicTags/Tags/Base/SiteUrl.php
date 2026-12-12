<?php
namespace Elemacy\Modules\DynamicTags\Tags\Base;

use Elementor\Core\DynamicTags\Data_Tag;
use Elementor\Modules\DynamicTags\Module;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

/**
 * Dynamic tag that supplies the home page URL.
 *
 * @since 1.0.0
 */
class SiteUrl extends Data_Tag
{
    /**
     * Returns the Site URL tag's name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-site-url';
    }

    /**
     * Returns the Site URL tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('Site URL', 'elemacy');
    }

    /**
     * Returns the panel group of the Site URL tag.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the value categories of the Site URL tag.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::URL_CATEGORY];
    }

    /**
     * Returns the home page URL.
     *
     * @since 1.0.0
     */
    public function get_value(array $options = [])
    {
        return home_url();
    }
}
