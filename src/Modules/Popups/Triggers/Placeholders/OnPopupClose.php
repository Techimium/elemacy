<?php

namespace Elemacy\Modules\Popups\Triggers\Placeholders;

defined('ABSPATH') || exit;

use Elemacy\Modules\Popups\Support\PopupChoices;

/**
 * Placeholder for the popup close trigger, listed without a working handler.
 *
 * @since 1.0.0
 */
class OnPopupClose extends PlaceholderTrigger
{
    /**
     * Returns the popup close trigger's name.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'on_popup_close';
    }

    /**
     * Returns the popup close trigger's label.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        return __('After Another Popup Closes', 'elemacy');
    }

    /**
     * The parameter keys must match elemacy-pro's OnPopupClose exactly (pinned
     * by a Pro test), so a popup saved with Pro active keeps them without it.
     *
     * @since 1.0.0
     */
    public function get_config_schema(): array
    {
        return [
            [
                'key'     => 'popup_id',
                'label'   => __('After this popup closes', 'elemacy'),
                'type'    => 'select',
                'default' => PopupChoices::NONE,
                'options' => PopupChoices::options(__('Any other popup', 'elemacy')),
            ],
        ];
    }
}
