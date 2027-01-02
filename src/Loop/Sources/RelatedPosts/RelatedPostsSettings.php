<?php

namespace Elemacy\Loop\Sources\RelatedPosts;

defined('ABSPATH') || exit;

use Elemacy\Loop\Sources\Posts\PostsSettings;

/**
 * The Related Posts source's setting names and defaults, written once for its
 * control, its query and its public policy.
 *
 * @since 1.0.0
 */
final class RelatedPostsSettings
{
    /**
     * Setting name of the taxonomies used to relate posts.
     *
     * @since 1.0.0
     */
    public const TAXONOMIES = 'related_posts_taxonomies';
    /**
     * Setting name of the field related posts are sorted by.
     *
     * @since 1.0.0
     */
    public const ORDER_BY = 'related_posts_orderby';
    /**
     * Setting name of the sort direction.
     *
     * @since 1.0.0
     */
    public const ORDER = 'related_posts_order';
    /**
     * Setting name of the switch that lists other posts when none are related.
     *
     * @since 1.0.0
     */
    public const FALLBACK = 'related_posts_fallback';

    /**
     * The widget's shared page size: see SharedPageSizeSourceInterface.
     *
     * @since 1.0.0
     */
    public const PER_PAGE = PostsSettings::PER_PAGE;

    /**
     * Default number of related posts per page.
     *
     * @since 1.0.0
     */
    public const DEFAULT_PER_PAGE = PostsSettings::DEFAULT_PER_PAGE;
    /**
     * Default field related posts are sorted by.
     *
     * @since 1.0.0
     */
    public const DEFAULT_ORDER_BY = 'date';
    /**
     * Default sort direction.
     *
     * @since 1.0.0
     */
    public const DEFAULT_ORDER = 'DESC';
    /**
     * Default of the fallback switch, which is off.
     *
     * @since 1.0.0
     */
    public const DEFAULT_FALLBACK = '';

    /**
     * Every value the Order By control offers.
     *
     * @since 1.0.0
     */
    public const ORDER_BY_CHOICES = ['date', 'modified', 'title', 'comment_count', 'menu_order', 'rand'];

    /**
     * Not controls: what the public policy adds for the query.
     *
     * @since 1.0.0
     */
    public const CURRENT_POST_ID = 'current_post_id';
    /**
     * Key marking a query made for a public request.
     *
     * @since 1.0.0
     */
    public const PUBLIC_QUERY = '_elemacy_public_query';

    /**
     * Returns the default of each scalar control, keyed by setting name.
     *
     * @since 1.0.0
     *
     * @return array<string, mixed> Each scalar control's default, keyed by its setting name.
     */
    public static function defaults(): array
    {
        return [
            self::PER_PAGE => self::DEFAULT_PER_PAGE,
            self::ORDER_BY => self::DEFAULT_ORDER_BY,
            self::ORDER => self::DEFAULT_ORDER,
            self::FALLBACK => self::DEFAULT_FALLBACK,
        ];
    }
}
