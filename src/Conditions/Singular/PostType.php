<?php

namespace Elemacy\Conditions\Singular;

defined('ABSPATH') || exit;

use Elemacy\Conditions\Specificity;
use Elemacy\Conditions\BaseCondition;
use Elemacy\Conditions\DTO\ConditionRuleDTO;
use Elemacy\Support\PostTypes;

/**
 * The display condition that matches singular content of a post type.
 *
 * @since 1.0.0
 */
class PostType extends BaseCondition
{
    /**
     * Returns the Singular condition's identifier.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'singular/post_type';
    }

    /**
     * Returns the Singular condition's type, which is singular.
     *
     * @since 1.0.0
     */
    public function get_type(): string
    {
        return 'singular';
    }

    /**
     * Returns the Singular condition's label.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        return __('Singular', 'elemacy');
    }

    /**
     * One post type with a value; every singular document without one.
     *
     * @since 1.0.0
     */
    public function get_specificity(ConditionRuleDTO $rule): int
    {
        return Specificity::narrowed($rule->value, Specificity::TYPE, Specificity::SECTION);
    }

    /**
     * Checks for a singular page, limited to the chosen post type if one is set.
     *
     * @since 1.0.0
     */
    public function check(ConditionRuleDTO $rule): bool
    {
        return $rule->value === '' ? is_singular() : is_singular($rule->value);
    }

    /**
     * Returns the post types offered as the Singular condition's values.
     *
     * @since 1.0.0
     */
    public function get_sub_values(): array
    {
        return PostTypes::as_sub_values();
    }
}
