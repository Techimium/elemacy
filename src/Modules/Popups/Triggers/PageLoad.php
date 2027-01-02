<?php

namespace Elemacy\Modules\Popups\Triggers;

defined('ABSPATH') || exit;

use Elemacy\Modules\Popups\DTO\TriggerDTO;

/**
 * Trigger that opens a popup when the page loads, after an optional delay.
 *
 * @since 1.0.0
 */
class PageLoad extends BaseTrigger
{
    /**
     * Returns the page load trigger's name.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'page_load';
    }

    /**
     * Returns the page load trigger's label.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        return __('On Page Load', 'elemacy');
    }

    /**
     * Returns the page load trigger's settings schema.
     *
     * @since 1.0.0
     */
    public function get_config_schema(): array
    {
        return [
            [
                'key'     => 'delay',
                'label'   => __('Delay (seconds)', 'elemacy'),
                'type'    => 'number',
                'default' => 0,
                'min'     => 0,
            ],
        ];
    }

    /**
     * Returns the page load trigger's browser config with its delay.
     *
     * @since 1.0.0
     */
    public function to_js_config(TriggerDTO $dto): array
    {
        $params = is_array($dto->params) ? $dto->params : [];

        return [
            'type'  => 'page_load',
            'delay' => (int) ($params['delay'] ?? 0),
        ];
    }
}
