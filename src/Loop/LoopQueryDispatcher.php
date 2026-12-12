<?php

namespace Elemacy\Loop;

defined('ABSPATH') || exit;

use Elemacy\Loop\Contracts\ContextualLoopSourceInterface;
use Elemacy\Loop\Contracts\LoopDataSourceInterface;
use Elemacy\Loop\Contracts\NativePostItemInterface;
use Elemacy\Loop\DTO\LoopResultDTO;
use WP_Query;

/**
 * The one way core asks a source for items: a whole LoopQuery for a source that
 * reads one, its settings otherwise. The enclosing frame is whatever loop
 * frame is current when the query runs.
 *
 * @since 1.0.0
 */
final class LoopQueryDispatcher
{
    /**
     * Asks a source for one page of items and preloads their featured images.
     *
     * @since 1.0.0
     */
    public static function items(LoopDataSourceInterface $source, array $settings, int $page = 1, bool $is_preview = false): LoopResultDTO
    {
        $result = $source instanceof ContextualLoopSourceInterface
            ? $source->query(new LoopQuery($settings, LoopContext::current_frame(), $page, $is_preview))
            : $source->get_items($settings);

        self::prime_thumbnails($result->items);

        return $result;
    }

    /**
     * Loads the featured images of a page of posts together, so a card or
     * template that shows them costs two queries per page, not two per item.
     * WordPress does this itself only for its main loop.
     *
     * @since 1.0.0
     *
     * @param array $items
     */
    private static function prime_thumbnails(array $items): void
    {
        $posts = [];

        foreach ($items as $item) {
            if ($item instanceof NativePostItemInterface) {
                $posts[] = $item->get_post();
            }
        }

        if (count($posts) > 1) {
            $page = new WP_Query();
            $page->posts = $posts;
            update_post_thumbnail_cache($page);
        }
    }
}
