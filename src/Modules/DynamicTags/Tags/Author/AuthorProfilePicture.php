<?php
namespace Elemacy\Modules\DynamicTags\Tags\Author;

use Elementor\Core\DynamicTags\Data_Tag;
use Elementor\Modules\DynamicTags\Module;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dynamic tag that supplies the author's avatar as an image.
 *
 * @since 1.0.0
 */
class AuthorProfilePicture extends Data_Tag
{
    /**
     * Returns the Author Profile Picture tag's name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-author-profile-picture';
    }

    /**
     * Returns the Author Profile Picture tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('Author Profile Picture', 'elemacy');
    }

    /**
     * Returns the panel group of the Author Profile Picture tag.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the value categories of the Author Profile Picture tag.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [
            Module::IMAGE_CATEGORY,
            Module::MEDIA_CATEGORY,
        ];
    }

    /**
     * Returns the URL of the author's 512px avatar as image data.
     *
     * @since 1.0.0
     */
    public function get_value(array $options = [])
    {
        $author_id = $this->get_author_id();

        if (!$author_id) {
            return [];
        }

        return [
            'id' => 0,
            'url' => get_avatar_url($author_id, ['size' => 512]),
        ];
    }

    /**
     * Returns the author ID the Author Profile Picture tag reads, or 0 if there is none.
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
