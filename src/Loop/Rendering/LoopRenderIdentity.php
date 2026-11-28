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
 * @internal
 */
final class LoopRenderIdentity
{
    private string $placement;
    private string $template;
    private string $source;
    private string $item;
    private int $occurrence;
    private string $batch;
    private string $parent;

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

    /** Safe to use directly as a CSS class token or HTML id attribute. */
    public function selector(): string
    {
        return $this->key();
    }
}
