<?php

namespace Elemacy\Modules\Popups\Triggers\Placeholders;

defined('ABSPATH') || exit;


/**
 * Pro placeholder: the real "On Scroll" trigger ships in elemacy-pro, which
 * overrides this by name when active. Shown locked in the UI to tease pro.
 *
 * @since 1.0.0
 */
class Scroll extends PlaceholderTrigger
{
    /**
     * Returns the scroll trigger's name.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'scroll';
    }

    /**
     * Returns the scroll trigger's label.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        return __('On Scroll', 'elemacy');
    }

    /**
     * Returns the scroll trigger's settings schema.
     *
     * @since 1.0.0
     */
    public function get_config_schema(): array
    {
        return [
            [
                'key'     => 'percentage',
                'label'   => __('Scroll %', 'elemacy'),
                'type'    => 'number',
                'default' => 50,
                'min'     => 0,
                'max'     => 100,
                'unit'    => '%',
            ],
        ];
    }
}
