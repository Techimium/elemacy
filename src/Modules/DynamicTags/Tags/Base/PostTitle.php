<?php

namespace Elemacy\Modules\DynamicTags\Tags\Base;

use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

/**
 * Dynamic tag that outputs the post title.
 *
 * @since 1.0.0
 */
class PostTitle extends Tag
{
    /**
     * Returns the Post Title tag's name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-post-title';
    }

    /**
     * Returns the Post Title tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return __('Post Title', 'elemacy');
    }

    /**
     * Returns the panel group of the Post Title tag.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the value categories of the Post Title tag.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::TEXT_CATEGORY];
    }

    /**
     * Prints the current post's title.
     *
     * @since 1.0.0
     */
    public function render()
    {
        echo wp_kses_post(get_the_title());
    }
}
