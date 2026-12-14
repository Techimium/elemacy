<?php

namespace Elemacy\Widgets\NavMenu;

defined('ABSPATH') || exit;

/**
 * What one `wp_nav_menu()` call of a Nav Menu widget needs from MenuMarkup's
 * filters. Its presence in the call's arguments is also what marks the menu as
 * the widget's own, so the filters leave every other menu alone.
 *
 * @since 1.0.0
 */
final class RenderContext
{
    /**
     * Whether the menu being rendered starts hidden behind the toggle.
     *
     * @since 1.0.0
     *
     * @var bool
     */
    private bool $collapsed;
    /**
     * Submenu indicator markup to add to parent items.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $indicator;

    /**
     * Stores the collapsed state and the submenu indicator.
     *
     * @since 1.0.0
     *
     * @param bool   $collapsed True for a dropdown tree that starts closed behind
     *                          the toggle: its links leave the tab order until it opens.
     * @param string $indicator Submenu indicator markup; empty for none.
     */
    public function __construct(bool $collapsed, string $indicator)
    {
        $this->collapsed = $collapsed;
        $this->indicator = $indicator;
    }

    /**
     * Checks whether this menu starts hidden behind the toggle.
     *
     * @since 1.0.0
     */
    public function is_collapsed(): bool
    {
        return $this->collapsed;
    }

    /**
     * Returns the submenu indicator markup, or an empty string.
     *
     * @since 1.0.0
     */
    public function indicator(): string
    {
        return $this->indicator;
    }
}
