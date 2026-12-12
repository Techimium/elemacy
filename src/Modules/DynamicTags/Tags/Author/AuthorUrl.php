<?php
namespace Elemacy\Modules\DynamicTags\Tags\Author;

use Elementor\Core\DynamicTags\Data_Tag;
use Elementor\Modules\DynamicTags\Module;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dynamic tag that supplies the URL of the author's posts archive.
 *
 * @since 1.0.0
 */
class AuthorUrl extends Data_Tag
{
    /**
     * Returns the Author URL tag's name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-author-url';
    }

    /**
     * Returns the Author URL tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('Author URL', 'elemacy');
    }

    /**
     * Returns the panel group of the Author URL tag.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the value categories of the Author URL tag.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::URL_CATEGORY];
    }

    /**
     * Returns the URL of the author's posts archive.
     *
     * @since 1.0.0
     */
    public function get_value(array $options = [])
    {
        $author_id = $this->get_author_id();

        if (!$author_id) {
            return '';
        }

        return get_author_posts_url($author_id);
    }

    /**
     * Returns the author ID the Author URL tag reads, or 0 if there is none.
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
