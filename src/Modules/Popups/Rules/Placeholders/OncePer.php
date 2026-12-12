<?php

namespace Elemacy\Modules\Popups\Rules\Placeholders;

defined('ABSPATH') || exit;


/**
 * Pro placeholder: the real "Show once per" rule ships in elemacy-pro, which
 * overrides this by name when active. Shown locked in the UI to tease pro.
 *
 * @since 1.0.0
 */
class OncePer extends PlaceholderRule
{
    /**
     * Returns the once per period rule's name.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'once_per';
    }

    /**
     * Returns the once per period rule's label.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        return __('Show once per', 'elemacy');
    }

    /**
     * Returns the once per period rule's settings schema.
     *
     * @since 1.0.0
     */
    public function get_config_schema(): array
    {
        return [
            [
                'key'     => 'period',
                'label'   => __('Period', 'elemacy'),
                'type'    => 'select',
                'default' => 'session',
                'options' => [
                    [
                        'value' => 'session',
                        'label' => __('Session', 'elemacy'),
                    ],
                    [
                        'value' => 'day',
                        'label' => __('Day', 'elemacy'),
                    ],
                    [
                        'value' => 'week',
                        'label' => __('Week', 'elemacy'),
                    ],
                    [
                        'value' => 'forever',
                        'label' => __('Forever', 'elemacy'),
                    ],
                ],
            ],
        ];
    }
}
