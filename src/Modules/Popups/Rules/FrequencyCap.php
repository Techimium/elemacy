<?php

namespace Elemacy\Modules\Popups\Rules;

defined('ABSPATH') || exit;

use Elemacy\Modules\Popups\DTO\RuleDTO;

/**
 * Rule that limits how many times a popup is shown.
 *
 * @since 1.0.0
 */
class FrequencyCap extends BaseRule
{
    /**
     * Returns the frequency cap rule's name.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'frequency_cap';
    }

    /**
     * Returns the frequency cap rule's label.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        return __('Show up to X times', 'elemacy');
    }

    /**
     * Returns the frequency cap rule's settings schema.
     *
     * @since 1.0.0
     */
    public function get_config_schema(): array
    {
        return [
            [
                'key'     => 'max',
                'label'   => __('Maximum displays', 'elemacy'),
                'type'    => 'number',
                'default' => 3,
                'min'     => 1,
            ],
        ];
    }

    /**
     * Returns the frequency cap rule's browser config.
     *
     * @since 1.0.0
     */
    public function to_js_config(RuleDTO $dto): array
    {
        $params = is_array($dto->params) ? $dto->params : [];

        return [
            'type' => 'frequency_cap',
            'max'  => (int) ($params['max'] ?? 3),
        ];
    }
}
