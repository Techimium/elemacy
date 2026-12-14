<?php
namespace Elemacy\Modules\DynamicTags\Tags\Author;

use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dynamic tag that outputs the author's display name.
 *
 * @since 1.0.0
 */
class AuthorName extends Tag
{
    /**
     * Returns the Author Name tag's name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-author-name';
    }

    /**
     * Returns the Author Name tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('Author Name', 'elemacy');
    }

    /**
     * Returns the panel group of the Author Name tag.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the value categories of the Author Name tag.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::TEXT_CATEGORY];
    }

    /**
     * Prints the author's display name.
     *
     * @since 1.0.0
     */
    public function render()
    {
        $author_id = $this->get_author_id();

        if (!$author_id) {
            return;
        }

        echo esc_html(get_the_author_meta('display_name', $author_id));
    }

    /**
     * Returns the author ID the Author Name tag reads, or 0 if there is none.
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
