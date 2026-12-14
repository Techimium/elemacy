<?php

namespace Elemacy\Loop\Contracts;

defined('ABSPATH') || exit;

use Elemacy\Loop\Address\AddressStep;

/**
 * Rebuilds the loop item one kind of address step points to, from its already
 * rebuilt and validated parent, and checks again that it may still be shown.
 * Registered by kind on AddressStepResolverRegistry.
 *
 * @since 1.0.0
 */
interface AddressStepResolverInterface
{
    /**
     * The step kind this resolver owns (see AddressStep::kind()).
     *
     * @since 1.0.0
     */
    public function get_kind(): string;

    /**
     * Rebuilds the item of a step, or returns null if it cannot be shown.
     *
     * @since 1.0.0
     *
     * @param AddressStep            $step A step of this resolver's kind, from a signed address.
     * @param LoopItemInterface|null $parent_item The rebuilt enclosing item; null at the root.
     * @return LoopItemInterface|null Null when the item no longer exists, is no longer public, or does not belong under $parent_item.
     */
    public function resolve(AddressStep $step, ?LoopItemInterface $parent_item): ?LoopItemInterface;

    /**
     * A short value that changes whenever the item's content or position
     * changes, so a later page never runs under a parent that changed after
     * its first page was served. Null when this kind has none.
     *
     * @since 1.0.0
     */
    public function fingerprint(LoopItemInterface $item): ?string;
}
