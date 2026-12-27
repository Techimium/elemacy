<?php

namespace Elemacy\Elementor\Preview;

defined('ABSPATH') || exit;

use Elemacy\Core\Constants\PostStatus;
use Elemacy\Support\PostTypes;

/**
 * Chooses the post an editor preview shows when the author left it on Auto:
 * the newest published post of the types the template targets, then the
 * newest Post, then the newest item of any public post type.
 *
 * @since 1.0.0
 */
final class PreviewPostPicker
{
    /**
     * Returns the ID of the newest published post among $post_types, falling
     * back to Posts and then to every public post type, or 0 when the site
     * has no published content.
     *
     * @since 1.0.0
     *
     * @param string[] $post_types Targeted post types; empty for none.
     */
    public static function newest(array $post_types = []): int
    {
        $public = PostTypes::public_names();
        $targeted = array_values(array_intersect(array_map('strval', $post_types), $public));

        foreach ([$targeted, in_array('post', $public, true) ? ['post'] : [], $public] as $candidates) {
            if (empty($candidates)) {
                continue;
            }

            $id = self::newest_of($candidates);

            if ($id > 0) {
                return $id;
            }
        }

        return 0;
    }

    /**
     * The newest published post among $post_types, or 0.
     *
     * @since 1.0.0
     *
     * @param string[] $post_types
     */
    private static function newest_of(array $post_types): int
    {
        $ids = get_posts([
            'post_type'        => $post_types,
            'post_status'      => PostStatus::PUBLISH,
            'posts_per_page'   => 1,
            'orderby'          => 'date',
            'order'            => 'DESC',
            'fields'           => 'ids',
            'no_found_rows'    => true,
            'suppress_filters' => false,
        ]);

        return $ids ? (int) $ids[0] : 0;
    }
}
