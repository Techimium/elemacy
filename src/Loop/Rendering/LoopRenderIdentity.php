<?php

namespace Elemacy\Loop\Rendering;

defined('ABSPATH') || exit;

use Elemacy\Loop\Support\LoopItemIdentity;

/**
 * The full presentation identity of one rendered loop item — everything names
 * as distinguishing one occurrence from another: placement/widget instance,
 * template, source namespace, item identity, occurrence (this item repeating
 * within one render), AJAX batch context, and the enclosing loop item's own
 * render key, so the same inner widget under two parent items never shares a
 * scope. See docs/features/loop-builder.md § Rationale.
 *
 * @since 1.0.0
 */
final class LoopRenderIdentity
{
    /**
     * Widget instance the item is rendered in.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $placement;
    /**
     * Template that renders the item.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $template;
    /**
     * Key of the data source that supplied the item.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $source;
    /**
     * The item's own identity.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $item;
    /**
     * Position of the item within the render.
     *
     * @since 1.0.0
     *
     * @var int
     */
    private int $occurrence;
    /**
     * Identifier of the request batch that renders the item.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $batch;
    /**
     * Render key of the enclosing loop item, or empty at the top level.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $parent;

    /**
     * Stores the values that tell one rendered item apart from another.
     *
     * @since 1.0.0
     */
    public function __construct(string $placement, string $template, string $source, string $item, int $occurrence = 0, string $batch = '', string $parent_key = '')
    {
        $this->placement = $placement;
        $this->template = $template;
        $this->source = $source;
        $this->item = $item;
        $this->occurrence = $occurrence;
        $this->batch = $batch;
        $this->parent = $parent_key;
    }

    /**
     * A key unique to exactly this rendered occurrence. Keeps the item's own
     * sanitized identity readable up front (matching existing markup, e.g.
     *
     * @since 1.0.0
     */
    public function key(): string
    {
        $scope = substr(md5(implode('|', [
            $this->placement,
            $this->template,
            $this->source,
            (string) $this->occurrence,
            $this->batch,
            $this->parent,
        ])), 0, 12);

        return LoopItemIdentity::sanitize($this->item) . '-' . $scope;
    }

    /**
     * Safe to use directly as a CSS class token or HTML id attribute.
     *
     * @since 1.0.0
     */
    public function selector(): string
    {
        return $this->key();
    }
}
