<?php

namespace Elemacy\Conditions\Placeholders;

defined('ABSPATH') || exit;

use Elemacy\Conditions\Specificity;
use Elemacy\Conditions\DTO\ConditionRuleDTO;
use Elemacy\Support\PostTypes;

/**
 * Locked placeholder for Pro's Search Results: Post Type condition.
 *
 * @since 1.0.0
 */
class SearchPostType extends PlaceholderCondition
{
    /**
     * Returns the Search Post Type condition's identifier.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'search/post_type';
    }

    /**
     * Returns the Search Post Type condition's type, which is search.
     *
     * @since 1.0.0
     */
    public function get_type(): string
    {
        return 'search';
    }

    /**
     * Returns the Search Post Type condition's label.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        return __('Search Results: Post Type', 'elemacy');
    }

    /**
     * One post type with a value; every search without one.
     *
     * @since 1.0.0
     */
    public function get_specificity(ConditionRuleDTO $rule): int
    {
        return Specificity::narrowed($rule->value, Specificity::OBJECT, Specificity::TYPE);
    }

    /**
     * Returns the post types offered as the Search Post Type condition's values.
     *
     * @since 1.0.0
     */
    public function get_sub_values(): array
    {
        return PostTypes::as_sub_values();
    }
}
