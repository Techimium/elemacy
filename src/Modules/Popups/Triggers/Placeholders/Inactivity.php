<?php

namespace Elemacy\Modules\Popups\Triggers\Placeholders;

defined('ABSPATH') || exit;


/**
 * Placeholder for the inactivity trigger, listed without a working handler.
 *
 * @since 1.0.0
 */
class Inactivity extends PlaceholderTrigger
{
    /**
     * Returns the inactivity trigger's name.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'inactivity';
    }

    /**
     * Returns the inactivity trigger's label.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        return __('After Inactivity', 'elemacy');
    }

    /**
     * Returns the inactivity trigger's settings schema.
     *
     * @since 1.0.0
     */
    public function get_config_schema(): array
    {
        return [
            [
                'key'     => 'delay',
                'label'   => __('Inactivity (seconds)', 'elemacy'),
                'type'    => 'number',
                'default' => 30,
                'min'     => 1,
            ],
        ];
    }
}
