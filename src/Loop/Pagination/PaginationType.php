<?php

namespace Elemacy\Loop\Pagination;

defined('ABSPATH') || exit;

/**
 * The saved `pagination_type` values of a Loop Grid. The three link types
 * render page links; the two incremental types append the next page's items
 * to the loop instead, and are always loaded in place.
 *
 * @since 1.0.0
 */
final class PaginationType
{
    /**
     * Pagination type showing page numbers.
     *
     * @since 1.0.0
     */
    public const NUMBERS = 'numbers';
    /**
     * Pagination type showing Previous and Next links only.
     *
     * @since 1.0.0
     */
    public const PREV_NEXT = 'prev_next';
    /**
     * Pagination type showing page numbers with Previous and Next links.
     *
     * @since 1.0.0
     */
    public const NUMBERS_AND_PREV_NEXT = 'numbers_and_prev_next';
    /**
     * Pagination type that appends the next page from a Load More button.
     *
     * @since 1.0.0
     */
    public const LOAD_MORE = 'load_more';
    /**
     * Pagination type that appends the next page as the visitor scrolls.
     *
     * @since 1.0.0
     */
    public const INFINITE_SCROLL = 'infinite_scroll';

    /**
     * Types that render page links and replace the loop.
     *
     * @since 1.0.0
     *
     * @var string[] Types that render page links and replace the loop.
     */
    public const LINKS = [self::NUMBERS, self::PREV_NEXT, self::NUMBERS_AND_PREV_NEXT];

    /**
     * Types that append the next page to the loop.
     *
     * @since 1.0.0
     *
     * @var string[] Types that append the next page to the loop.
     */
    public const INCREMENTAL = [self::LOAD_MORE, self::INFINITE_SCROLL];

    /**
     * Checks whether a pagination type appends items to the loop.
     *
     * @since 1.0.0
     */
    public static function is_incremental($type): bool
    {
        return in_array($type, self::INCREMENTAL, true);
    }
}
