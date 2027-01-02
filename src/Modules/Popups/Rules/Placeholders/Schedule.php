<?php

namespace Elemacy\Modules\Popups\Rules\Placeholders;

defined('ABSPATH') || exit;


/**
 * Placeholder for the date schedule rule, listed without a working check.
 *
 * @since 1.0.0
 */
class Schedule extends PlaceholderRule
{
    /**
     * Returns the date schedule rule's name.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'schedule';
    }

    /**
     * Returns the date schedule rule's label.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        return __('Between dates', 'elemacy');
    }

    /**
     * Returns the date schedule rule's settings schema.
     *
     * @since 1.0.0
     */
    public function get_config_schema(): array
    {
        return [
            [
                'key'     => 'start',
                'label'   => __('Start date', 'elemacy'),
                'type'    => 'datetime',
                'default' => '',
            ],
            [
                'key'     => 'end',
                'label'   => __('End date', 'elemacy'),
                'type'    => 'datetime',
                'default' => '',
            ],
        ];
    }
}
