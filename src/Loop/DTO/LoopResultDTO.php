<?php

namespace Elemacy\Loop\DTO;

defined('ABSPATH') || exit;

use Elemacy\Http\DTO\DTO;
use Elemacy\Loop\Contracts\LoopItemInterface;

/**
 * One data source's resolved items for one widget render, plus enough
 * pagination bookkeeping for the loop widgets' existing pagination UI to
 * keep working regardless of which source produced the items.
 *
 * @since 1.0.0
 */
class LoopResultDTO extends DTO
{
    /**
     * Loop items of the requested page.
     *
     * @since 1.0.0
     *
     * @var LoopItemInterface[]
     */
    public $items = [];

    /**
     * Number of matching items across all pages.
     *
     * @since 1.0.0
     *
     * @var int Total matching items across every page.
     */
    public $total_items = 0;

    /**
     * Number of pages at the current page size.
     *
     * @since 1.0.0
     *
     * @var int Number of pages at the current per-page size.
     */
    public $max_num_pages = 0;

    /**
     * Stores whether the source's items can be paginated.
     *
     * @since 1.0.0
     *
     * @var bool Whether this source's items can be paginated at all.
     */
    public $supports_pagination = false;

    /**
     * Reason there are no items, shown to editors only.
     *
     * @since 1.0.0
     *
     * @var string|null Why there are no items, shown to editors only (e.g. a loop placed outside the item it reads from).
     */
    public $notice = null;

    /**
     * Sets up the result with its items and pagination numbers.
     *
     * @since 1.0.0
     *
     * @param LoopItemInterface[] $items
     */
    public function __construct(array $items = [], int $total_items = 0, int $max_num_pages = 0, bool $supports_pagination = false, ?string $notice = null)
    {
        $this->items = $items;
        $this->total_items = $total_items;
        $this->max_num_pages = $max_num_pages;
        $this->supports_pagination = $supports_pagination;
        $this->notice = $notice;
    }
}
