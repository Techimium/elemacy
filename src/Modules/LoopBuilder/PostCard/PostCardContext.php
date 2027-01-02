<?php

namespace Elemacy\Modules\LoopBuilder\PostCard;

defined('ABSPATH') || exit;

/**
 * What a part may need to know about the card and list it renders in.
 *
 * @since 1.0.0
 */
final class PostCardContext
{
    /**
     * Whether the whole card links to the post.
     *
     * @since 1.0.0
     *
     * @var bool
     */
    private bool $whole_card_link;
    /**
     * Whether the card has a visible title that links to the post.
     *
     * @since 1.0.0
     *
     * @var bool
     */
    private bool $title_is_linked;
    /**
     * Whether card links open in a new tab.
     *
     * @since 1.0.0
     *
     * @var bool
     */
    private bool $new_tab;
    /**
     * Zero-based position of the card in the current batch of results.
     *
     * @since 1.0.0
     *
     * @var int
     */
    private int $occurrence;
    /**
     * Page number of the results the card belongs to.
     *
     * @since 1.0.0
     *
     * @var int
     */
    private int $page;

    /**
     * Stores the card's link options, position and page number.
     *
     * @since 1.0.0
     */
    public function __construct(bool $whole_card_link, bool $title_is_linked, bool $new_tab, int $occurrence, int $page)
    {
        $this->whole_card_link = $whole_card_link;
        $this->title_is_linked = $title_is_linked;
        $this->new_tab = $new_tab;
        $this->occurrence = $occurrence;
        $this->page = $page;
    }

    /**
     * Checks whether the whole card links to the post.
     *
     * @since 1.0.0
     */
    public function whole_card_link(): bool
    {
        return $this->whole_card_link;
    }

    /**
     * Whether a linked Title part already gives this card its link to the post.
     *
     * @since 1.0.0
     */
    public function title_is_linked(): bool
    {
        return $this->title_is_linked;
    }

    /**
     * Returns the card's position in the current batch of results.
     *
     * @since 1.0.0
     */
    public function occurrence(): int
    {
        return $this->occurrence;
    }

    /**
     * Returns the page number the card belongs to.
     *
     * @since 1.0.0
     */
    public function page(): int
    {
        return $this->page;
    }

    /**
     * The target and rel attributes of a link, with a leading space, or nothing.
     *
     * @since 1.0.0
     */
    public function link_attributes(): string
    {
        return $this->new_tab ? ' target="_blank" rel="noopener"' : '';
    }
}
