<?php

namespace Elemacy\Loop\Placement;

defined('ABSPATH') || exit;

use Elemacy\Loop\Contracts\PlacementResolverInterface;
use Elemacy\Loop\Rendering\LoopTemplateRenderStack;
use Elemacy\Loop\Support\LoopLimits;

/**
 * A Loop Grid widget authored inside a loop item template — the owner is the
 * template actively rendering right now, not an independently reachable page.
 *
 * @since 1.0.0
 */
final class NestedLoopPlacementResolver implements PlacementResolverInterface
{
    /**
     * Deepest loop template nesting this placement accepts.
     *
     * @since 1.0.0
     */
    public const MAX_DEPTH = LoopLimits::MAX_DEPTH;

    /**
     * Returns the nested loop placement type key.
     *
     * @since 1.0.0
     */
    public function get_key(): string
    {
        return 'nested_loop';
    }

    /**
     * Returns the template lineage if the owner is the template rendering now, else null.
     *
     * @since 1.0.0
     */
    public function resolve(int $owner_id): ?array
    {
        $lineage = LoopTemplateRenderStack::stack();
        if (empty($lineage) || end($lineage) !== $owner_id || count($lineage) > self::MAX_DEPTH) {
            return null;
        }

        return ['lineage' => $lineage];
    }
}
