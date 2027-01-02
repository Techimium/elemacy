<?php

namespace Elemacy\Modules\Popups\Rules\Placeholders;

defined('ABSPATH') || exit;


/**
 * Placeholder for the referrer URL rule, listed without a working check.
 *
 * @since 1.0.0
 */
class Referrer extends PlaceholderRule
{
    /**
     * Returns the referrer URL rule's name.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'referrer';
    }

    /**
     * Returns the referrer URL rule's label.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        return __('Arriving from URL', 'elemacy');
    }

    /**
     * Returns the referrer URL rule's settings schema.
     *
     * @since 1.0.0
     */
    public function get_config_schema(): array
    {
        return [
            [
                'key'     => 'url',
                'label'   => __('Referrer URL', 'elemacy'),
                'type'    => 'text',
                'default' => '',
            ],
        ];
    }
}
