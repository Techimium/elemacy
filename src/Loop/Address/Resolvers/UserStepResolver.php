<?php

namespace Elemacy\Loop\Address\Resolvers;

defined('ABSPATH') || exit;

use Elemacy\Loop\Address\AddressStep;
use Elemacy\Loop\Contracts\AddressStepResolverInterface;
use Elemacy\Loop\Contracts\LoopItemInterface;
use Elemacy\Loop\Items\UserLoopItem;
use WP_User;

/**
 * `user:{id}` — a user the Users source listed. The address was signed by the
 * server for that loop, so this only checks that the user still exists.
 *
 * @since 1.0.0
 */
final class UserStepResolver implements AddressStepResolverInterface
{
    /**
     * Returns the user step kind.
     *
     * @since 1.0.0
     */
    public function get_kind(): string
    {
        return 'user';
    }

    /**
     * Returns the loop item of an existing user, or null.
     *
     * @since 1.0.0
     */
    public function resolve(AddressStep $step, ?LoopItemInterface $parent_item): ?LoopItemInterface
    {
        $id = ctype_digit($step->locator()) ? (int) $step->locator() : 0;
        $user = $id > 0 ? get_userdata($id) : false;

        return $user instanceof WP_User ? new UserLoopItem($user) : null;
    }

    /**
     * Returns null because user items have no change fingerprint.
     *
     * @since 1.0.0
     */
    public function fingerprint(LoopItemInterface $item): ?string
    {
        return null;
    }
}
