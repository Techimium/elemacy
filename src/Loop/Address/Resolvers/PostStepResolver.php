<?php

namespace Elemacy\Loop\Address\Resolvers;

defined('ABSPATH') || exit;

use Elemacy\Loop\Address\AddressStep;
use Elemacy\Loop\Contracts\AddressStepResolverInterface;
use Elemacy\Loop\Contracts\LoopItemInterface;
use Elemacy\Loop\Contracts\NativePostItemInterface;
use Elemacy\Loop\Items\PostLoopItem;
use Elemacy\Loop\Placement\HostFacts;

/**
 * `post:{id}` — a post, while it is still publicly viewable.
 *
 * @since 1.0.0
 */
final class PostStepResolver implements AddressStepResolverInterface
{
    /**
     * Returns the post step kind.
     *
     * @since 1.0.0
     */
    public function get_kind(): string
    {
        return 'post';
    }

    /**
     * Returns the loop item of a publicly viewable post, or null.
     *
     * @since 1.0.0
     */
    public function resolve(AddressStep $step, ?LoopItemInterface $parent_item): ?LoopItemInterface
    {
        $id = ctype_digit($step->locator()) ? (int) $step->locator() : 0;
        $post = $id > 0 ? get_post($id) : null;

        return HostFacts::is_public_post($post) ? new PostLoopItem($post) : null;
    }

    /**
     * Returns the post's last modified time in GMT, or null.
     *
     * @since 1.0.0
     */
    public function fingerprint(LoopItemInterface $item): ?string
    {
        return $item instanceof NativePostItemInterface ? (string) $item->get_post()->post_modified_gmt : null;
    }
}
