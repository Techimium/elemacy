<?php
namespace Elemacy\Modules\DynamicTags\Tags\Base;

use Elementor\Core\DynamicTags\Data_Tag;
use Elementor\Modules\DynamicTags\Module;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

/**
 * Dynamic tag that supplies the current post's permalink.
 *
 * @since 1.0.0
 */
class PostUrl extends Data_Tag
{
    /**
     * Returns the Post URL tag's name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-post-url';
    }

    /**
     * Returns the Post URL tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('Post URL', 'elemacy');
    }

    /**
     * Returns the panel group of the Post URL tag.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the value categories of the Post URL tag.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::URL_CATEGORY];
    }

    /**
     * Returns the permalink of the current post.
     *
     * @since 1.0.0
     */
    public function get_value(array $options = [])
    {
        return get_permalink();
    }
}
