<?php

namespace Elemacy\Conditions\Placeholders;

defined('ABSPATH') || exit;

use Elemacy\Conditions\Specificity;
use Elemacy\Conditions\DTO\ConditionRuleDTO;

/**
 * Locked placeholder for Pro's Blog / Posts Page condition.
 *
 * @since 1.0.0
 */
class Blog extends PlaceholderCondition
{
    /**
     * Returns the Blog condition's identifier.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'general/blog';
    }

    /**
     * Returns the Blog condition's type, which is general.
     *
     * @since 1.0.0
     */
    public function get_type(): string
    {
        return 'general';
    }

    /**
     * Returns the Blog condition's label.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        return __('Blog / Posts Page', 'elemacy');
    }

    /**
     * The posts index.
     *
     * @since 1.0.0
     */
    public function get_specificity(ConditionRuleDTO $rule): int
    {
        return Specificity::TYPE;
    }
}
