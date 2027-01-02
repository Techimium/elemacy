<?php

namespace Elemacy\Modules\Popups\Support;

defined('ABSPATH') || exit;

/**
 * Names of the popup types.
 *
 * @since 1.0.0
 */
class PopupTypes
{
    /**
     * Type of the centered modal popup.
     *
     * @since 1.0.0
     */
    public const POPUP    = 'popup';
    /**
     * Type of the top or bottom bar.
     *
     * @since 1.0.0
     */
    public const TOPBAR   = 'topbar';
    /**
     * Type of the banner.
     *
     * @since 1.0.0
     */
    public const BANNER   = 'banner';
    /**
     * Type of the floating element.
     *
     * @since 1.0.0
     */
    public const FLOATING = 'floating';
}
