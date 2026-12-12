<?php

namespace Elemacy\Modules\Popups\Rules\Placeholders;

defined('ABSPATH') || exit;


/**
 * Placeholder for the browser rule, listed without a working check.
 *
 * @since 1.0.0
 */
class Browser extends PlaceholderRule
{
    /**
     * Returns the browser rule's name.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'browser';
    }

    /**
     * Returns the browser rule's label.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        return __('By browser', 'elemacy');
    }

    /**
     * Returns the browser rule's settings schema.
     *
     * @since 1.0.0
     */
    public function get_config_schema(): array
    {
        return [
            [
                'key'     => 'browsers',
                'label'   => __('Browsers', 'elemacy'),
                'type'    => 'checkbox-group',
                'default' => [],
                'options' => [
                    [
                        'value' => 'chrome',
                        'label' => __('Chrome', 'elemacy'),
                    ],
                    [
                        'value' => 'firefox',
                        'label' => __('Firefox', 'elemacy'),
                    ],
                    [
                        'value' => 'safari',
                        'label' => __('Safari', 'elemacy'),
                    ],
                    [
                        'value' => 'edge',
                        'label' => __('Edge', 'elemacy'),
                    ],
                ],
            ],
        ];
    }
}
