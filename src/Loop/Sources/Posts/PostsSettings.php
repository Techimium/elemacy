<?php

namespace Elemacy\Loop\Sources\Posts;

defined('ABSPATH') || exit;

use Elemacy\Loop\Access\PublicLoopLimits;

/**
 * The Posts source's setting names and defaults, written once. The names are
 * saved in sites' Elementor data, and Elementor stores nothing for a control
 * left at its default, so neither ever changes (loop-control-defaults.php
 * pins both). The control, the query and the public policy all read them
 * from here, so page 1 and page 2 can never disagree.
 *
 * @since 1.0.0
 */
final class PostsSettings
{
    /**
     * Setting name of the post type to list.
     *
     * @since 1.0.0
     */
    public const POST_TYPE = 'post_type';
    /**
     * Setting name of the number of posts per page.
     *
     * @since 1.0.0
     */
    public const PER_PAGE = 'posts_per_page';
    /**
     * Setting name of the number of posts to skip.
     *
     * @since 1.0.0
     */
    public const OFFSET = 'offset';
    /**
     * Setting name of the field posts are sorted by.
     *
     * @since 1.0.0
     */
    public const ORDER_BY = 'orderby';
    /**
     * Setting name of the sort direction.
     *
     * @since 1.0.0
     */
    public const ORDER = 'order';
    /**
     * Setting name of the switch that leaves out the current post.
     *
     * @since 1.0.0
     */
    public const EXCLUDE_CURRENT = 'exclude_current_post';
    /**
     * Setting name of the terms posts must have.
     *
     * @since 1.0.0
     */
    public const INCLUDE_TERMS = 'posts_include_terms';
    /**
     * Setting name of the authors to include.
     *
     * @since 1.0.0
     */
    public const INCLUDE_AUTHORS = 'posts_include_authors';
    /**
     * Setting name of the posts to leave out.
     *
     * @since 1.0.0
     */
    public const EXCLUDE_POSTS = 'posts_exclude_posts';
    /**
     * Setting name of the terms posts must not have.
     *
     * @since 1.0.0
     */
    public const EXCLUDE_TERMS = 'posts_exclude_terms';
    /**
     * Setting name of the authors to leave out.
     *
     * @since 1.0.0
     */
    public const EXCLUDE_AUTHORS = 'posts_exclude_authors';
    /**
     * Setting name of the publish date range.
     *
     * @since 1.0.0
     */
    public const DATE_RANGE = 'posts_date_range';
    /**
     * Setting name of the custom range start date.
     *
     * @since 1.0.0
     */
    public const DATE_AFTER = 'posts_date_after';
    /**
     * Setting name of the custom range end date.
     *
     * @since 1.0.0
     */
    public const DATE_BEFORE = 'posts_date_before';
    /**
     * Setting name of the custom field conditions.
     *
     * @since 1.0.0
     */
    public const META_CONDITIONS = 'posts_meta_conditions';
    /**
     * Setting name of the custom field used for sorting.
     *
     * @since 1.0.0
     */
    public const ORDER_META_KEY = 'posts_order_meta_key';
    /**
     * Setting name of the switch that ignores sticky posts.
     *
     * @since 1.0.0
     */
    public const IGNORE_STICKY = 'posts_ignore_sticky';
    /**
     * Setting name of the switch that skips posts already shown.
     *
     * @since 1.0.0
     */
    public const AVOID_DUPLICATES = 'posts_avoid_duplicates';
    /**
     * Setting name of the Query ID passed to the query arguments filter.
     *
     * @since 1.0.0
     */
    public const QUERY_ID = 'posts_query_id';

    /**
     * Post type listed when none is chosen.
     *
     * @since 1.0.0
     */
    public const DEFAULT_POST_TYPE = 'post';
    /**
     * Default number of posts per page.
     *
     * @since 1.0.0
     */
    public const DEFAULT_PER_PAGE = 6;
    /**
     * Default number of posts to skip.
     *
     * @since 1.0.0
     */
    public const DEFAULT_OFFSET = 0;
    /**
     * Default field posts are sorted by.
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
     * Default of the exclude current post switch.
     *
     * @since 1.0.0
     */
    public const DEFAULT_EXCLUDE_CURRENT = 'yes';

    /**
     * Every value the Order By control offers.
     *
     * @since 1.0.0
     */
    public const ORDER_BY_CHOICES = ['date', 'modified', 'title', 'author', 'comment_count', 'menu_order', 'rand', 'id', 'meta_value', 'meta_value_num'];

    /**
     * The Order By choices that sort by the custom field named in ORDER_META_KEY.
     *
     * @since 1.0.0
     */
    public const META_ORDERS = ['meta_value', 'meta_value_num'];

    /**
     * Not controls: what the public policy adds for the query.
     *
     * @since 1.0.0
     */
    public const CURRENT_POST_ID = 'current_post_id';
    /**
     * Key holding the original offset while a later page adds to it.
     *
     * @since 1.0.0
     */
    public const OFFSET_BASE = 'offset_override_base';
    /**
     * Key marking a query made for a public request.
     *
     * @since 1.0.0
     */
    public const PUBLIC_QUERY = '_elemacy_public_query';
    /**
     * Key marking a list without pagination, whose total is not counted.
     *
     * @since 1.0.0
     */
    // Set (never saved) for a list the widget shows without pagination, so
    // the query skips counting every match.
    public const UNPAGINATED = '_elemacy_unpaginated';

    /**
     * The page size every post source runs with, whatever was saved: a whole
     * number from 1 to 100, and the default for an empty, missing, zero,
     * negative or non-numeric value. The editor preview, the first page and
     * the pagination endpoint all read it here.
     *
     * @since 1.0.0
     *
     * @param mixed $value
     */
    public static function page_size($value): int
    {
        if (!is_numeric($value) || is_nan((float) $value) || (float) $value < 1) {
            return self::DEFAULT_PER_PAGE;
        }

        return (float) $value >= PublicLoopLimits::MAX_ITEMS ? PublicLoopLimits::MAX_ITEMS : (int) $value;
    }

    /**
     * Returns the default of each control, keyed by setting name.
     *
     * @since 1.0.0
     *
     * @return array<string, mixed> Each control's default, keyed by its setting name.
     */
    public static function defaults(): array
    {
        return [
            self::POST_TYPE => self::DEFAULT_POST_TYPE,
            self::PER_PAGE => self::DEFAULT_PER_PAGE,
            self::OFFSET => self::DEFAULT_OFFSET,
            self::ORDER_BY => self::DEFAULT_ORDER_BY,
            self::ORDER => self::DEFAULT_ORDER,
            self::EXCLUDE_CURRENT => self::DEFAULT_EXCLUDE_CURRENT,
            self::DATE_RANGE => '',
            self::DATE_AFTER => '',
            self::DATE_BEFORE => '',
            self::ORDER_META_KEY => '',
            self::IGNORE_STICKY => 'yes',
            self::AVOID_DUPLICATES => '',
            self::QUERY_ID => '',
        ];
    }
}
