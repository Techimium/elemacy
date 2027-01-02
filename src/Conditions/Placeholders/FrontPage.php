<?php

namespace Elemacy\Conditions\Placeholders;

defined('ABSPATH') || exit;

use Elemacy\Conditions\Specificity;
use Elemacy\Conditions\DTO\ConditionRuleDTO;

/**
 * Locked placeholder for Pro's Front Page condition.
 *
 * @since 1.0.0
 */
class FrontPage extends PlaceholderCondition
{
    /**
     * Returns the Front Page condition's identifier.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'general/front_page';
    }

    /**
     * Returns the Front Page condition's type, which is general.
     *
     * @since 1.0.0
     */
    public function get_type(): string
    {
        return 'general';
    }

    /**
     * Returns the Front Page condition's label.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        return __('Front Page', 'elemacy');
    }

    /**
     * Exactly one page: the site front page.
     *
     * @since 1.0.0
     */
    public function get_specificity(ConditionRuleDTO $rule): int
    {
        return Specificity::OBJECT;
    }
}
