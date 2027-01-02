<?php

namespace Elemacy\Loop\Contracts;

defined('ABSPATH') || exit;

/**
 * Handed to {@see \Elemacy\Core\Hooks::LOOP_PLACEMENT_RESOLVERS_REGISTER_ACTION}
 * listeners. Adds a placement resolver, keyed by get_key(); a later one for
 * the same key replaces the earlier one.
 *
 * @since 1.0.0
 */
interface PlacementResolverRegistrarInterface
{
    /**
     * Adds a placement resolver, replacing one with the same key.
     *
     * @since 1.0.0
     */
    public function register(PlacementResolverInterface $resolver): void;
}
