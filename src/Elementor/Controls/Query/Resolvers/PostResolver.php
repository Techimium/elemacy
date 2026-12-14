<?php

namespace Elemacy\Elementor\Controls\Query\Resolvers;

defined('ABSPATH') || exit;

use Elemacy\Core\Constants\PostStatus;
use Elemacy\Elementor\Contracts\QueryResolverInterface;
use Elemacy\Http\DTO\QueryResultDTO;
use Elemacy\Support\PostTypes;
use WP_Post;

/**
 * Posts of any public type. `query` may narrow the post types and statuses.
 *
 * @since 1.0.0
 */
class PostResolver implements QueryResolverInterface
{
    /**
     * Resolver key for posts.
     *
     * @since 1.0.0
     */
    public const KEY = 'post';

    /**
     * Returns the post resolver's key.
     *
     * @since 1.0.0
     */
    public function key(): string
    {
        return self::KEY;
    }

    /**
     * Returns the capability needed to search posts.
     *
     * @since 1.0.0
     */
    public function capability(): string
    {
        return 'edit_posts';
    }

    /**
     * Returns published posts of public types that match the term.
     *
     * @since 1.0.0
     */
    public function search(array $query, string $term): array
    {
        $posts = get_posts([
            'post_type'        => $this->resolve_post_types($query),
            // Never from the request: this answers anyone who can edit a
            // post, so a requested status would list other people's drafts
            // and private posts.
            'post_status'      => [PostStatus::PUBLISH],
            's'                => $term,
            'posts_per_page'   => self::MAX_RESULTS,
            'orderby'          => 'date',
            'order'            => 'DESC',
            'no_found_rows'    => true,
            'suppress_filters' => false,
        ]);

        return array_map(fn (WP_Post $post): QueryResultDTO => $this->post_result($post), $posts);
    }

    /**
     * Returns labels of the given posts that the current user may read.
     *
     * @since 1.0.0
     */
    public function titles(array $query, array $ids): array
    {
        $posts = get_posts([
            'post_type'        => $this->resolve_post_types($query),
            'post_status'      => PostStatus::ANY,
            'post__in'         => $ids,
            'posts_per_page'   => count($ids),
            'orderby'          => 'post__in',
            'no_found_rows'    => true,
            'suppress_filters' => false,
        ]);

        $titles = [];

        foreach ($posts as $post) {
            if ($this->may_read($post)) {
                $titles[$post->ID] = $this->post_result($post)->text;
            }
        }

        return $titles;
    }

    /**
     * A stored id may point to a post that is not published, such as the
     * author's own draft, so any status is looked up. Its title is disclosed
     * only when WordPress would let this user read the post.
     *
     * @since 1.0.0
     */
    private function may_read(WP_Post $post): bool
    {
        return PostStatus::PUBLISH === $post->post_status || current_user_can('read_post', $post->ID);
    }

    /**
     * Turns a post into a result labelled with its title and post type.
     *
     * @since 1.0.0
     */
    private function post_result(WP_Post $post): QueryResultDTO
    {
        $post_type  = get_post_type_object($post->post_type);
        $type_label = $post_type ? $post_type->labels->singular_name : $post->post_type;
        $title      = '' !== $post->post_title ? $post->post_title : __('(no title)', 'elemacy');

        $dto       = new QueryResultDTO();
        $dto->id   = (int) $post->ID;
        /* translators: 1: post title, 2: post type singular name. */
        $dto->text = sprintf(__('%1$s (%2$s)', 'elemacy'), $title, $type_label);

        return $dto;
    }

    /**
     * Post types to search, intersected with the public types so a crafted request
     * can't enumerate private/internal post types.
     *
     * @since 1.0.0
     *
     * @param array<string, mixed> $query
     *
     * @return string[]
     */
    private function resolve_post_types(array $query): array
    {
        $allowed = PostTypes::public_names();

        if (empty($allowed)) {
            $allowed = [self::KEY];
        }

        $requested = array_filter(array_map('sanitize_key', (array) ($query['post_type'] ?? [])));

        if (empty($requested)) {
            return $allowed;
        }

        $valid = array_values(array_intersect($requested, $allowed));

        return empty($valid) ? $allowed : $valid;
    }
}
