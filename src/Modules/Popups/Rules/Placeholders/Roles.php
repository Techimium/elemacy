<?php

namespace Elemacy\Modules\Popups\Rules\Placeholders;

defined('ABSPATH') || exit;


/**
 * Placeholder for the user roles rule, listed without a working check.
 *
 * @since 1.0.0
 */
class Roles extends PlaceholderRule
{
    /**
     * Returns the user roles rule's name.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'roles';
    }

    /**
     * Returns the user roles rule's label.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        return __('By user role', 'elemacy');
    }

    /**
     * Returns the user roles rule's settings schema.
     *
     * @since 1.0.0
     */
    public function get_config_schema(): array
    {
        return [
            [
                'key'     => 'roles',
                'label'   => __('User roles', 'elemacy'),
                'type'    => 'checkbox-group',
                'default' => [],
                'options' => [],
            ],
        ];
    }
}
