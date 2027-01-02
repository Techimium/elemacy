<?php

namespace Elemacy\Loop\Placement;

defined('ABSPATH') || exit;

use Elemacy\Loop\Contracts\PlacementResolverInterface;

/**
 * An ordinary singular page/post built with Elementor is its own placement.
 *
 * @since 1.0.0
 */
final class PagePlacementResolver implements PlacementResolverInterface
{
    /**
     * Returns the page placement type key.
     *
     * @since 1.0.0
     */
    public function get_key(): string
    {
        return 'page';
    }

    /**
     * Returns the post ID if the owner is the singular post being viewed, else null.
     *
     * @since 1.0.0
     */
    public function resolve(int $owner_id): ?array
    {
        if (!is_singular() || get_queried_object_id() !== $owner_id) {
            return null;
        }

        return ['post_id' => $owner_id];
    }
}
