<?php

namespace Elemacy\Modules\Popups\Support;

defined('ABSPATH') || exit;

use Elemacy\Core\Hooks;

/**
 * Supplies the default display settings of each popup type.
 *
 * @since 1.0.0
 */
class DisplayDefaults
{
    /**
     * Default blur of the popup overlay.
     *
     * @since 1.0.0
     */
    public const DEFAULT_OVERLAY_BLUR = 0;
    /**
     * Largest blur the popup overlay allows.
     *
     * @since 1.0.0
     */
    public const MAX_OVERLAY_BLUR     = 40;

    /**
     * Default DisplaySettings for a given popup type.
     *
     * @since 1.0.0
     *
     * @param string $type
     * @return array
     */
    public static function for_type(string $type): array
    {
        switch ($type) {
            case PopupTypes::TOPBAR:
                $defaults = [
                    'position' => 'top',
                    'sticky' => false,
                    'overlay' => [
                        'enabled' => false,
                        'color' => '#000000',
                        'opacity' => 0.6,
                        'blur' => self::DEFAULT_OVERLAY_BLUR,
                    ],
                    'animation' => [
                        'in' => 'slide-down',
                        'out' => 'slide-up',
                    ],
                    'close' => [
                        'button' => true,
                        'auto_close_s' => 0,
                        'on_overlay_click' => false,
                        'on_esc' => false,
                    ],
                    'prevent_body_scroll' => false,
                    'width' => [
                        'value' => 100,
                        'unit' => '%',
                    ],
                    'z_index' => 9990,
                ];
                break;

            case PopupTypes::FLOATING:
                $defaults = [
                    'position' => 'bottom-right',
                    'sticky' => false,
                    'overlay' => [
                        'enabled' => false,
                        'color' => '#000000',
                        'opacity' => 0.6,
                        'blur' => self::DEFAULT_OVERLAY_BLUR,
                    ],
                    'animation' => [
                        'in' => 'fade',
                        'out' => 'fade',
                    ],
                    'close' => [
                        'button' => false,
                        'auto_close_s' => 0,
                        'on_overlay_click' => false,
                        'on_esc' => false,
                    ],
                    'prevent_body_scroll' => false,
                    'width' => [
                        'value' => 360,
                        'unit' => 'px',
                    ],
                    'z_index' => 9980,
                ];
                break;

            case PopupTypes::BANNER:
                // A banner floats like the floating element, but reads as a wide
                // promotional bar (bottom-anchored, dismissible) by default.
                $defaults = [
                    'position' => 'bottom',
                    'sticky' => false,
                    'overlay' => [
                        'enabled' => false,
                        'color' => '#000000',
                        'opacity' => 0.6,
                        'blur' => self::DEFAULT_OVERLAY_BLUR,
                    ],
                    'animation' => [
                        'in' => 'slide-up',
                        'out' => 'slide-down',
                    ],
                    'close' => [
                        'button' => true,
                        'auto_close_s' => 0,
                        'on_overlay_click' => false,
                        'on_esc' => false,
                    ],
                    'prevent_body_scroll' => false,
                    'width' => [
                        'value' => 720,
                        'unit' => 'px',
                    ],
                    'z_index' => 9970,
                ];
                break;

            case PopupTypes::POPUP:
            default:
                $defaults = [
                    'position' => 'center',
                    'sticky' => false,
                    'overlay' => [
                        'enabled' => true,
                        'color' => '#000000',
                        'opacity' => 0.6,
                        'blur' => self::DEFAULT_OVERLAY_BLUR,
                    ],
                    'animation' => [
                        'in' => 'fade',
                        'out' => 'fade',
                    ],
                    'close' => [
                        'button' => true,
                        'auto_close_s' => 0,
                        'on_overlay_click' => true,
                        'on_esc' => true,
                    ],
                    'prevent_body_scroll' => true,
                    'width' => [
                        'value' => 600,
                        'unit' => 'px',
                    ],
                    'z_index' => 9999,
                ];
                break;
        }

        /**
         * Filters the default display settings of a popup type.
         *
         * @since 1.0.0
         */
        return apply_filters(Hooks::POPUP_DISPLAY_SETTINGS_FILTER, $defaults, $type);
    }
}
