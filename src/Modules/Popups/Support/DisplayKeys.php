<?php

namespace Elemacy\Modules\Popups\Support;

defined('ABSPATH') || exit;

/**
 * Layout/behavior control keys shared by PopupDocument (writer) and
 * DocumentDisplay (reader) — a persisted contract, so renaming a literal in
 * only one place would orphan saved popups.
 *
 * @since 1.0.0
 */
final class DisplayKeys
{
    /**
     * Setting key of the popup's position.
     *
     * @since 1.0.0
     */
    public const POSITION        = 'elemacy_position';
    /**
     * Setting key of the sticky top bar option.
     *
     * @since 1.0.0
     */
    public const STICKY          = 'elemacy_sticky';
    /**
     * Setting key of the popup's width.
     *
     * @since 1.0.0
     */
    public const WIDTH           = 'elemacy_width';
    /**
     * Setting key of the popup's z-index.
     *
     * @since 1.0.0
     */
    public const Z_INDEX         = 'elemacy_z_index';
    /**
     * Setting key of the horizontal offset for a custom position.
     *
     * @since 1.0.0
     */
    public const OFFSET_X        = 'elemacy_offset_x';
    /**
     * Setting key of the vertical offset for a custom position.
     *
     * @since 1.0.0
     */
    public const OFFSET_Y        = 'elemacy_offset_y';
    /**
     * Setting key of the gap between the popup and the screen edges.
     *
     * @since 1.0.0
     */
    public const SCREEN_GAP      = 'elemacy_screen_gap';
    /**
     * Setting key of how content taller than the popup behaves.
     *
     * @since 1.0.0
     */
    public const CONTENT_OVERFLOW = 'elemacy_content_overflow';

    /**
     * Setting key of the overlay colour.
     *
     * @since 1.0.0
     */
    public const OVERLAY_COLOR   = 'elemacy_overlay_color';
    /**
     * Setting key of the overlay opacity.
     *
     * @since 1.0.0
     */
    public const OVERLAY_OPACITY = 'elemacy_overlay_opacity';
    /**
     * Setting key of the overlay blur.
     *
     * @since 1.0.0
     */
    public const OVERLAY_BLUR    = 'elemacy_overlay_blur';

    /**
     * Setting key of the opening animation.
     *
     * @since 1.0.0
     */
    public const ANIMATION_IN    = 'elemacy_animation_in';
    /**
     * Setting key of the closing animation.
     *
     * @since 1.0.0
     */
    public const ANIMATION_OUT   = 'elemacy_animation_out';

    /**
     * Setting key of the close button option.
     *
     * @since 1.0.0
     */
    public const CLOSE_BUTTON    = 'elemacy_close_button';
    /**
     * Setting key of the delay before the popup closes itself.
     *
     * @since 1.0.0
     */
    public const AUTO_CLOSE      = 'elemacy_auto_close';
    /**
     * Setting key of the close on overlay click option.
     *
     * @since 1.0.0
     */
    public const CLOSE_ON_OVERLAY = 'elemacy_close_on_overlay';
    /**
     * Setting key of the close on Escape key option.
     *
     * @since 1.0.0
     */
    public const CLOSE_ON_ESC    = 'elemacy_close_on_esc';
    /**
     * Setting key of the option that locks page scrolling.
     *
     * @since 1.0.0
     */
    public const PREVENT_SCROLL  = 'elemacy_prevent_scroll';
}
