<?php

namespace Elemacy\Modules\Popups\Triggers;

defined('ABSPATH') || exit;

use Elemacy\Modules\Popups\DTO\TriggerDTO;

/**
 * Trigger that opens a popup when a chosen element is clicked.
 *
 * @since 1.0.0
 */
class Click extends BaseTrigger
{
    /**
     * Returns the click trigger's name.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'click';
    }

    /**
     * Returns the click trigger's label.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        return __('On Click', 'elemacy');
    }

    /**
     * Returns the click trigger's settings schema.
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

    /**
     * Returns the click trigger's browser config with its selector.
     *
     * @since 1.0.0
     */
    public function to_js_config(TriggerDTO $dto): array
    {
        $params = is_array($dto->params) ? $dto->params : [];

        return [
            'type'     => 'click',
            'selector' => (string) ($params['selector'] ?? ''),
        ];
    }
}
