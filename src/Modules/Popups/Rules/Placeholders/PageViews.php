<?php

namespace Elemacy\Modules\Popups\Rules\Placeholders;

defined('ABSPATH') || exit;


/**
 * Placeholder for the page views rule, listed without a working check.
 *
 * @since 1.0.0
 */
class PageViews extends PlaceholderRule
{
    /**
     * Returns the page views rule's name.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'page_views';
    }

    /**
     * Returns the page views rule's label.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        return __('After X page views', 'elemacy');
    }

    /**
     * Returns the page views rule's settings schema.
     *
     * @since 1.0.0
     */
    public function get_config_schema(): array
    {
        return [
            [
                'key'     => 'count',
                'label'   => __('Page views', 'elemacy'),
                'type'    => 'number',
                'default' => 3,
                'min'     => 1,
            ],
        ];
    }
}
