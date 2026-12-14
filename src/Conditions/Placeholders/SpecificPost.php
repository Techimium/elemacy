<?php

namespace Elemacy\Conditions\Placeholders;

defined('ABSPATH') || exit;

use Elemacy\Conditions\Specificity;
use Elemacy\Conditions\DTO\ConditionRuleDTO;

/**
 * Locked placeholder for Pro's Specific Post / Page condition.
 *
 * @since 1.0.0
 */
class SpecificPost extends PlaceholderCondition
{
    /**
     * Returns the Specific Post condition's identifier.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'singular/specific_post';
    }

    /**
     * Returns the Specific Post condition's type, which is singular.
     *
     * @since 1.0.0
     */
    public function get_type(): string
    {
        return 'singular';
    }

    /**
     * Returns the Specific Post condition's label.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        return __('Specific Post / Page', 'elemacy');
    }

    /**
     * As Pro's real condition: a rule names one post.
     *
     * @since 1.0.0
     */
    public function requires_value(): bool
    {
        return true;
    }

    /**
     * One post with a value; every singular document without one.
     *
     * @since 1.0.0
     */
    public function get_specificity(ConditionRuleDTO $rule): int
    {
        return Specificity::narrowed($rule->value, Specificity::OBJECT, Specificity::SECTION);
    }
}
