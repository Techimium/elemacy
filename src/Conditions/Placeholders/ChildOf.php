<?php

namespace Elemacy\Conditions\Placeholders;

defined('ABSPATH') || exit;

use Elemacy\Conditions\Specificity;
use Elemacy\Conditions\DTO\ConditionRuleDTO;

/**
 * Locked placeholder for Pro's Child Of condition.
 *
 * @since 1.0.0
 */
class ChildOf extends PlaceholderCondition
{
    /**
     * Returns the Child Of condition's identifier.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'singular/child_of';
    }

    /**
     * Returns the Child Of condition's type, which is singular.
     *
     * @since 1.0.0
     */
    public function get_type(): string
    {
        return 'singular';
    }

    /**
     * Returns the Child Of condition's label.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        return __('Child Of', 'elemacy');
    }

    /**
     * Always names one ancestor; never matches without a value.
     *
     * @since 1.0.0
     */
    public function get_specificity(ConditionRuleDTO $rule): int
    {
        return Specificity::OBJECT;
    }
}
