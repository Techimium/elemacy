<?php

namespace Elemacy\Modules\Popups\Rules\Placeholders;

defined('ABSPATH') || exit;


/**
 * Placeholder for the sessions count rule, listed without a working check.
 *
 * @since 1.0.0
 */
class Sessions extends PlaceholderRule
{
    /**
     * Returns the sessions count rule's name.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'sessions';
    }

    /**
     * Returns the sessions count rule's label.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        return __('After X sessions', 'elemacy');
    }

    /**
     * Returns the sessions count rule's settings schema.
     *
     * @since 1.0.0
     */
    public function get_config_schema(): array
    {
        return [
            [
                'key'     => 'count',
                'label'   => __('Sessions', 'elemacy'),
                'type'    => 'number',
                'default' => 2,
                'min'     => 1,
            ],
        ];
    }
}
