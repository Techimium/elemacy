<?php

namespace Elemacy\Conditions\Placeholders;

defined('ABSPATH') || exit;

use Elemacy\Conditions\Specificity;
use Elemacy\Conditions\DTO\ConditionRuleDTO;

/**
 * Locked placeholder for Pro's By Author condition.
 *
 * @since 1.0.0
 */
class ByAuthor extends PlaceholderCondition
{
    /**
     * Returns the By Author condition's identifier.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'singular/by_author';
    }

    /**
     * Returns the By Author condition's type, which is singular.
     *
     * @since 1.0.0
     */
    public function get_type(): string
    {
        return 'singular';
    }

    /**
     * Returns the By Author condition's label.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        return __('By Author', 'elemacy');
    }

    /**
     * One author with a value; every singular document without one.
     *
     * @since 1.0.0
     */
    public function get_specificity(ConditionRuleDTO $rule): int
    {
        return Specificity::narrowed($rule->value, Specificity::OBJECT, Specificity::SECTION);
    }
}
