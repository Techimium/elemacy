<?php

namespace Elemacy\Conditions\Search;

defined('ABSPATH') || exit;

use Elemacy\Conditions\Specificity;
use Elemacy\Conditions\BaseCondition;
use Elemacy\Conditions\DTO\ConditionRuleDTO;

/**
 * Any search results page, whatever post types are searched. The narrower
 * "Search Results: Post Type" is a Pro condition.
 *
 * @since 1.0.0
 */
class AllResults extends BaseCondition
{
    /**
     * Returns the Search Results condition's identifier.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'search/all';
    }

    /**
     * Returns the Search Results condition's type, which is search.
     *
     * @since 1.0.0
     */
    public function get_type(): string
    {
        return 'search';
    }

    /**
     * Returns the Search Results condition's label.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        return __('Search Results', 'elemacy');
    }

    /**
     * The search results state.
     *
     * @since 1.0.0
     */
    public function get_specificity(ConditionRuleDTO $rule): int
    {
        return Specificity::TYPE;
    }

    /**
     * The only condition for every search results page, so it is offered
     * wherever such a page is targeted: Search Results templates, and the
     * Header and Footer shown on them (and popups, as every condition is).
     *
     * @since 1.0.0
     */
    public function get_applicable_template_types(): array
    {
        return ['header', 'footer', 'search'];
    }

    /**
     * Checks whether the current request is a search results page.
     *
     * @since 1.0.0
     */
    public function check(ConditionRuleDTO $rule): bool
    {
        return is_search();
    }
}
