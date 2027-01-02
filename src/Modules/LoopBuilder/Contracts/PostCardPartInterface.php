<?php

namespace Elemacy\Modules\LoopBuilder\Contracts;

defined('ABSPATH') || exit;

use Elemacy\Modules\LoopBuilder\PostCard\PostCardContext;
use Elemacy\Widgets\BaseWidget;
use Elementor\Repeater;
use WP_Post;

/**
 * One kind of element a post card can contain.
 *
 * @since 1.0.0
 */
interface PostCardPartInterface
{
    /**
     * Stable identifier saved in each row's `part` setting.
     *
     * @since 1.0.0
     */
    public function key(): string;

    /**
     * Returns the part's name as shown to the editor.
     *
     * @since 1.0.0
     */
    public function label(): string;

    /**
     * This part's row settings and their defaults, which fill in anything a
     * saved row is missing on every page.
     *
     * @since 1.0.0
     *
     * @return array<string, mixed>
     */
    public function defaults(): array;

    /**
     * Adds this part's row controls, each named with its key as a prefix and
     * limited by $condition to rows of this part.
     *
     * @since 1.0.0
     *
     * @param Repeater $rows
     * @param array    $condition
     * @return void
     */
    public function register_row_controls(Repeater $rows, array $condition): void;

    /**
     * Adds the style section for this part to the widget.
     *
     * @since 1.0.0
     */
    public function register_style_section(BaseWidget $widget): void;

    /**
     * This part's markup for one post, escaped, without its wrapper. Empty when
     * the post has nothing to show here.
     *
     * @since 1.0.0
     *
     * @param WP_Post         $post
     * @param array           $row  The row's settings, with defaults filled in.
     * @param PostCardContext $card
     * @return string
     */
    public function render(WP_Post $post, array $row, PostCardContext $card): string;

    /**
     * Whether adjacent rows of this part share one wrapper, with $this->join() between them.
     *
     * @since 1.0.0
     */
    public function groups_adjacent_rows(): bool;

    /**
     * What goes between two adjacent rows of this part.
     *
     * @since 1.0.0
     *
     * @param array $row The later row's settings.
     * @return string
     */
    public function join(array $row): string;
}
