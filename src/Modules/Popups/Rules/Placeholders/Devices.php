<?php

namespace Elemacy\Modules\Popups\Rules\Placeholders;

defined('ABSPATH') || exit;


/**
 * Pro placeholder: the real "Show on devices" rule ships in elemacy-pro,
 * which overrides this by name when active. Shown locked in the UI to tease pro.
 *
 * @since 1.0.0
 */
class Devices extends PlaceholderRule
{
    /**
     * Returns the devices rule's name.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'devices';
    }

    /**
     * Returns the devices rule's label.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        return __('Show on devices', 'elemacy');
    }

    /**
     * Returns the devices rule's settings schema.
     *
     * @since 1.0.0
     */
    public function get_config_schema(): array
    {
        return [
            [
                'key'     => 'allow',
                'label'   => __('Show on', 'elemacy'),
                'type'    => 'checkbox-group',
                'default' => ['desktop', 'tablet', 'mobile'],
                'options' => [
                    [
                        'value' => 'desktop',
                        'label' => __('Desktop', 'elemacy'),
                    ],
                    [
                        'value' => 'tablet',
                        'label' => __('Tablet', 'elemacy'),
                    ],
                    [
                        'value' => 'mobile',
                        'label' => __('Mobile', 'elemacy'),
                    ],
                ],
            ],
        ];
    }
}
