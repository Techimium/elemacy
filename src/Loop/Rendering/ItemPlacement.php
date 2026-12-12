<?php

namespace Elemacy\Loop\Rendering;

defined('ABSPATH') || exit;

/**
 * Where one item sits in the current render: which widget instance, source and
 * position, and which page of the list it belongs to.
 *
 * @since 1.0.0
 */
final class ItemPlacement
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
     * Key of the data source that supplied the item.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $source;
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
     * Page of the list the item belongs to.
     *
     * @since 1.0.0
     *
     * @var int
     */
    private int $page;

    /**
     * Stores where an item sits in the current render.
     *
     * @since 1.0.0
     *
     * @param string $placement  The rendering widget instance.
     * @param string $source     The data source key.
     * @param int    $occurrence Zero-based position within this render.
     * @param string $batch      Distinguishes a page loaded in place; empty on the first render.
     * @param int    $page       One-based page of the list this item belongs to.
     */
    public function __construct(string $placement, string $source, int $occurrence = 0, string $batch = '', int $page = 1)
    {
        $this->placement = $placement;
        $this->source = $source;
        $this->occurrence = $occurrence;
        $this->batch = $batch;
        $this->page = $page;
    }

    /**
     * Returns the widget instance the item is rendered in.
     *
     * @since 1.0.0
     */
    public function placement(): string
    {
        return $this->placement;
    }

    /**
     * Returns the key of the data source that supplied the item.
     *
     * @since 1.0.0
     */
    public function source(): string
    {
        return $this->source;
    }

    /**
     * Returns the position of the item within the render.
     *
     * @since 1.0.0
     */
    public function occurrence(): int
    {
        return $this->occurrence;
    }

    /**
     * Returns the identifier of the request batch.
     *
     * @since 1.0.0
     */
    public function batch(): string
    {
        return $this->batch;
    }

    /**
     * Returns the page of the list the item belongs to.
     *
     * @since 1.0.0
     */
    public function page(): int
    {
        return $this->page;
    }
}
