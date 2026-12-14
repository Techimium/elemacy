<?php

namespace Elemacy\Conditions\Placeholders;

defined('ABSPATH') || exit;

use Elemacy\Conditions\Specificity;
use Elemacy\Conditions\DTO\ConditionRuleDTO;

/**
 * Locked placeholder for Pro's 404 Not Found condition.
 *
 * @since 1.0.0
 */
class NotFound extends PlaceholderCondition
{
    /**
     * Returns the Not Found condition's identifier.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'general/not_found';
    }

    /**
     * Returns the Not Found condition's type, which is general.
     *
     * @since 1.0.0
     */
    public function get_type(): string
    {
        return 'general';
    }

    /**
     * Returns the Not Found condition's label.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        return __('404 Not Found', 'elemacy');
    }

    /**
     * The 404 state.
     *
     * @since 1.0.0
     */
    public function get_specificity(ConditionRuleDTO $rule): int
    {
        return Specificity::TYPE;
    }
}
