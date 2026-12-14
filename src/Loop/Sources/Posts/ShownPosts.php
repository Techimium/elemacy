<?php

namespace Elemacy\Loop\Sources\Posts;

defined('ABSPATH') || exit;

/**
 * The posts lists have already shown in this request, for lists that avoid
 * repeating them.
 *
 * @since 1.0.0
 */
final class ShownPosts
{
    /**
     * IDs of the posts already shown in this request, stored as array keys.
     *
     * @since 1.0.0
     *
     * @var array<int, true>
     */
    private static array $ids = [];

    /**
     * Records posts as shown.
     *
     * @since 1.0.0
     *
     * @param int[] $ids
     * @return void
     */
    public static function add(array $ids): void
    {
        foreach ($ids as $id) {
            self::$ids[(int) $id] = true;
        }
    }

    /**
     * Returns the IDs of all posts shown so far.
     *
     * @since 1.0.0
     *
     * @return int[]
     */
    public static function all(): array
    {
        return array_keys(self::$ids);
    }

    /**
     * Forgets all posts recorded as shown.
     *
     * @since 1.0.0
     */
    public static function reset(): void
    {
        self::$ids = [];
    }
}
