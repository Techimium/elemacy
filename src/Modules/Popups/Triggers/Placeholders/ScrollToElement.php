<?php

namespace Elemacy\Modules\Popups\Triggers\Placeholders;

defined('ABSPATH') || exit;


/**
 * Placeholder for the scroll to element trigger, listed without a working handler.
 *
 * @since 1.0.0
 */
class ScrollToElement extends PlaceholderTrigger
{
    /**
     * Returns the scroll to element trigger's name.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'scroll_to_element';
    }

    /**
     * Returns the scroll to element trigger's label.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        return __('On Scroll To Element', 'elemacy');
    }

    /**
     * Returns the scroll to element trigger's settings schema.
     *
     * @since 1.0.0
     */
    public function get_config_schema(): array
    {
        return [
            [
                'key'     => 'selector',
                'label'   => __('CSS selector', 'elemacy'),
                'type'    => 'text',
                'default' => '',
            ],
        ];
    }
}
