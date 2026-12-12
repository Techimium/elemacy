<?php
namespace Elemacy\Modules\DynamicTags\Tags\Archive;

use Elementor\Core\DynamicTags\Data_Tag;
use Elementor\Modules\DynamicTags\Module;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dynamic tag that supplies the URL of the current archive.
 *
 * @since 1.0.0
 */
class ArchiveUrl extends Data_Tag
{
    /**
     * Returns the Archive URL tag's name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-archive-url';
    }

    /**
     * Returns the Archive URL tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('Archive URL', 'elemacy');
    }

    /**
     * Returns the panel group of the Archive URL tag.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the value categories of the Archive URL tag.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::URL_CATEGORY];
    }

    /**
     * Returns the URL of the queried term, author or post type archive.
     *
     * @since 1.0.0
     */
    public function get_value(array $options = [])
    {
        $queried_object = get_queried_object();

        if ($queried_object instanceof \WP_Term) {
            $term_link = get_term_link($queried_object);

            return is_wp_error($term_link) ? '' : $term_link;
        }

        if ($queried_object instanceof \WP_User) {
            return get_author_posts_url($queried_object->ID);
        }

        if ($queried_object instanceof \WP_Post_Type) {
            return get_post_type_archive_link($queried_object->name);
        }

        return '';
    }
}
