<?php

namespace Elemacy\Modules\Popups\Triggers\Placeholders;

defined('ABSPATH') || exit;


/**
 * Placeholder for the exit intent trigger, listed without a working handler.
 *
 * @since 1.0.0
 */
class ExitIntent extends PlaceholderTrigger
{
    /**
     * Returns the exit intent trigger's name.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'exit_intent';
    }

    /**
     * Returns the exit intent trigger's label.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        return __('On Exit Intent', 'elemacy');
    }

    /**
     * Returns the exit intent trigger's settings schema.
     *
     * @since 1.0.0
     */
    public function get_config_schema(): array
    {
        return [];
    }
}
