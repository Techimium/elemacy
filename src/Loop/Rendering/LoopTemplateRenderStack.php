<?php

namespace Elemacy\Loop\Rendering;

defined('ABSPATH') || exit;

/**
 * Tracks the chain of loop template IDs currently rendering, outermost first.
 * Lets a nested Loop Grid widget's placement resolver prove its owner is the
 * template actually being rendered right now, not an arbitrary published loop
 * template ID.
 *
 * @since 1.0.0
 */
final class LoopTemplateRenderStack
{
    /**
     * IDs of the loop templates rendering now, outermost first.
     *
     * @since 1.0.0
     *
     * @var int[]
     */
    private static array $stack = [];

    /**
     * Adds a template to the render chain.
     *
     * @since 1.0.0
     */
    public static function push(int $template_id): void
    {
        self::$stack[] = $template_id;
    }

    /**
     * Removes the innermost template from the render chain.
     *
     * @since 1.0.0
     */
    public static function pop(): void
    {
        array_pop(self::$stack);
    }

    /**
     * Returns the IDs of the templates rendering now, outermost first.
     *
     * @since 1.0.0
     *
     * @return int[] Outermost first; the last entry is the template rendering right now.
     */
    public static function stack(): array
    {
        return self::$stack;
    }
}
