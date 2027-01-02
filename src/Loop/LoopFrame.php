<?php

namespace Elemacy\Loop;

defined('ABSPATH') || exit;

use Elemacy\Loop\Address\ItemAddress;
use Elemacy\Loop\Contracts\LoopItemInterface;

/**
 * One loop item as it is being rendered: the item, where it lives (its
 * address), which source and template rendered it, its position in that render
 * and the render key that scopes its styles.
 *
 * @since 1.0.0
 */
final class LoopFrame
{
    /**
     * The loop item being rendered.
     *
     * @since 1.0.0
     *
     * @var LoopItemInterface
     */
    private LoopItemInterface $item;
    /**
     * Where the item lives, or null past the nesting limit.
     *
     * @since 1.0.0
     *
     * @var ItemAddress|null
     */
    private ?ItemAddress $address;
    /**
     * Key of the data source that supplied the item.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $source_key;
    /**
     * ID of the template rendering the item.
     *
     * @since 1.0.0
     *
     * @var int
     */
    private int $template_id;
    /**
     * Position of the item in its render.
     *
     * @since 1.0.0
     *
     * @var int
     */
    private int $index;
    /**
     * Key that scopes the styles of this rendered item.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $render_key;

    /**
     * Stores an item together with its address and render details.
     *
     * @since 1.0.0
     */
    public function __construct(LoopItemInterface $item, ?ItemAddress $address, string $source_key = '', int $template_id = 0, int $index = 0, string $render_key = '')
    {
        $this->item = $item;
        $this->address = $address;
        $this->source_key = $source_key;
        $this->template_id = $template_id;
        $this->index = $index;
        $this->render_key = $render_key;
    }

    /**
     * Returns the loop item of this frame.
     *
     * @since 1.0.0
     */
    public function item(): LoopItemInterface
    {
        return $this->item;
    }

    /**
     * Null when the frame sits deeper than the nesting limit allows an address.
     *
     * @since 1.0.0
     */
    public function address(): ?ItemAddress
    {
        return $this->address;
    }

    /**
     * Returns the key of the data source that supplied the item.
     *
     * @since 1.0.0
     */
    public function source_key(): string
    {
        return $this->source_key;
    }

    /**
     * Returns the ID of the template rendering the item.
     *
     * @since 1.0.0
     */
    public function template_id(): int
    {
        return $this->template_id;
    }

    /**
     * Returns the position of the item in its render.
     *
     * @since 1.0.0
     */
    public function index(): int
    {
        return $this->index;
    }

    /**
     * Returns the key that scopes this item's styles.
     *
     * @since 1.0.0
     */
    public function render_key(): string
    {
        return $this->render_key;
    }
}
