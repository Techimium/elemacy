<?php

namespace Elemacy\Conditions\Placeholders;

defined('ABSPATH') || exit;

use Elemacy\Conditions\Specificity;
use Elemacy\Conditions\DTO\ConditionRuleDTO;

/**
 * Locked placeholder for Pro's Date Archive condition.
 *
 * @since 1.0.0
 */
class DateArchive extends PlaceholderCondition
{
    /**
     * Returns the Date Archive condition's identifier.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'archive/date';
    }

    /**
     * Returns the Date Archive condition's type, which is archive.
     *
     * @since 1.0.0
     */
    public function get_type(): string
    {
        return 'archive';
    }

    /**
     * Returns the Date Archive condition's label.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        return __('Date Archive', 'elemacy');
    }

    /**
     * Every date archive; carries no value to narrow by.
     *
     * @since 1.0.0
     */
    public function get_specificity(ConditionRuleDTO $rule): int
    {
        return Specificity::TYPE;
    }
}
