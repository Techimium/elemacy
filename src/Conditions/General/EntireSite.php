<?php

namespace Elemacy\Conditions\General;

defined('ABSPATH') || exit;

use Elemacy\Conditions\Specificity;
use Elemacy\Conditions\BaseCondition;
use Elemacy\Conditions\DTO\ConditionRuleDTO;

/**
 * The display condition that matches every request.
 *
 * @since 1.0.0
 */
class EntireSite extends BaseCondition
{
    /**
     * Returns the Entire Site condition's identifier.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'general/entire_site';
    }

    /**
     * Returns the Entire Site condition's type, which is general.
     *
     * @since 1.0.0
     */
    public function get_type(): string
    {
        return 'general';
    }

    /**
     * Returns the Entire Site condition's label.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        return __('Entire Site', 'elemacy');
    }

    /**
     * Matches everything, by definition the broadest level.
     *
     * @since 1.0.0
     */
    public function get_specificity(ConditionRuleDTO $rule): int
    {
        return Specificity::SITE;
    }

    /**
     * Returns true, because every request is part of the entire site.
     *
     * @since 1.0.0
     */
    public function check(ConditionRuleDTO $rule): bool
    {
        return true;
    }
}
