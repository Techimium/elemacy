<?php

namespace Elemacy\Loop;

defined('ABSPATH') || exit;

/**
 * Everything one loop query is asked with: the settings to run, the loop frame
 * it renders inside (if any), the page, and whether it is an editor preview.
 * New query abilities arrive as new fields here, not as new interfaces.
 *
 * @since 1.0.0
 */
final class LoopQuery
{
    /**
     * Settings the loop query runs with.
     *
     * @since 1.0.0
     *
     * @var array
     */
    private array $settings;
    /**
     * Loop frame this loop renders inside, or null at the top level.
     *
     * @since 1.0.0
     *
     * @var LoopFrame|null
     */
    private ?LoopFrame $parent;
    /**
     * Requested page number, at least 1.
     *
     * @since 1.0.0
     *
     * @var int
     */
    private int $page;
    /**
     * Whether the query is for an editor preview.
     *
     * @since 1.0.0
     *
     * @var bool
     */
    private bool $is_preview;

    /**
     * Stores the query inputs, raising any page below 1 to 1.
     *
     * @since 1.0.0
     */
    public function __construct(array $settings, ?LoopFrame $parent_frame = null, int $page = 1, bool $is_preview = false)
    {
        $this->settings = $settings;
        $this->parent = $parent_frame;
        $this->page = max(1, $page);
        $this->is_preview = $is_preview;
    }

    /**
     * The editor's widget settings, or what the source's public policy returned for a visitor.
     *
     * @since 1.0.0
     */
    public function settings(): array
    {
        return $this->settings;
    }

    /**
     * The loop frame this loop renders inside, or null at the top level.
     *
     * @since 1.0.0
     */
    public function parent(): ?LoopFrame
    {
        return $this->parent;
    }

    /**
     * Returns the requested page number.
     *
     * @since 1.0.0
     */
    public function page(): int
    {
        return $this->page;
    }

    /**
     * Checks whether the query is for an editor preview.
     *
     * @since 1.0.0
     */
    public function is_preview(): bool
    {
        return $this->is_preview;
    }
}
