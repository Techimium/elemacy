<?php

namespace Elemacy\Loop\Contracts;

defined('ABSPATH') || exit;

use WP_User;

/**
 * Optional capability: a loop item backed by a real WP_User implements this so
 * callers that specifically need native user identity (Dynamic Tags' own User
 * resolver, chiefly) can ask for it directly — a narrower, more precise seam
 * than routing everything through the generic LoopItemInterface::get_field() key
 * contract, and one that never requires checking a concrete item class.
 *
 * @since 1.0.0
 */
interface NativeUserItemInterface
{
    /**
     * Returns the WordPress user behind the item.
     *
     * @since 1.0.0
     */
    public function get_user(): WP_User;
}
