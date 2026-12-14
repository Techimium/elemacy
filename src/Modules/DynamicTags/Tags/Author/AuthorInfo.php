<?php
namespace Elemacy\Modules\DynamicTags\Tags\Author;

use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dynamic tag that outputs the author's biography.
 *
 * @since 1.0.0
 */
class AuthorInfo extends Tag
{
    /**
     * Returns the Author Info tag's name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-author-info';
    }

    /**
     * Returns the Author Info tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('Author Info', 'elemacy');
    }

    /**
     * Returns the panel group of the Author Info tag.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the value categories of the Author Info tag.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::TEXT_CATEGORY];
    }

    /**
     * Prints the author's biographical description.
     *
     * @since 1.0.0
     */
    public function render()
    {
        $author_id = $this->get_author_id();

        if (!$author_id) {
            return;
        }

        echo wp_kses_post(get_the_author_meta('description', $author_id));
    }

    /**
     * Returns the author ID the Author Info tag reads, or 0 if there is none.
     *
     * @since 1.0.0
     */
    protected function get_author_id()
    {
        $post = get_post();

        if ($post) {
            return $post->post_author;
        }

        $author = get_queried_object();

        return ($author instanceof \WP_User) ? $author->ID : 0;
    }
}
