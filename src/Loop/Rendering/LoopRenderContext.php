<?php

namespace Elemacy\Loop\Rendering;

defined('ABSPATH') || exit;

/**
 * The stack of render identities currently being rendered, innermost last —
 * the render-identity counterpart to LoopContext's item stack, used by the
 * dynamic-CSS layer to scope per-item styles to exactly the occurrence
 * currently rendering, not merely the current item's domain identity.
 *
 * @since 1.0.0
 */
final class LoopRenderContext
{
    /**
     * Render identities being rendered, innermost last.
     *
     * @since 1.0.0
     *
     * @var LoopRenderIdentity[]
     */
    private static array $stack = [];

    /**
     * Pushes the identity of the item about to render.
     *
     * @since 1.0.0
     */
    public static function push(LoopRenderIdentity $identity): void
    {
        self::$stack[] = $identity;
    }

    /**
     * Removes the innermost render identity.
     *
     * @since 1.0.0
     */
    public static function pop(): void
    {
        array_pop(self::$stack);
    }

    /**
     * Returns the innermost render identity, or null outside a loop render.
     *
     * @since 1.0.0
     */
    public static function current(): ?LoopRenderIdentity
    {
        $count = count(self::$stack);

        return $count > 0 ? self::$stack[$count - 1] : null;
    }

    /**
     * Returns the render identities, outermost first.
     *
     * @since 1.0.0
     *
     * @return LoopRenderIdentity[] Outermost first.
     */
    public static function stack(): array
    {
        return self::$stack;
    }

    /**
     * Returns how many loop items are being rendered inside one another.
     *
     * @since 1.0.0
     */
    public static function depth(): int
    {
        return count(self::$stack);
    }
}
