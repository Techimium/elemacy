<?php

namespace Elemacy\Conditions\Placeholders;

defined('ABSPATH') || exit;

use Elemacy\Conditions\Specificity;
use Elemacy\Conditions\DTO\ConditionRuleDTO;

/**
 * Locked placeholder for Pro's Author Archive condition.
 *
 * @since 1.0.0
 */
class AuthorArchive extends PlaceholderCondition
{
    /**
     * Returns the Author Archive condition's identifier.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'archive/author';
    }

    /**
     * Returns the Author Archive condition's type, which is archive.
     *
     * @since 1.0.0
     */
    public function get_type(): string
    {
        return 'archive';
    }

    /**
     * Returns the Author Archive condition's label.
     *
     * @since 1.0.0
     */
    public function get_label(): string
    {
        return __('Author Archive', 'elemacy');
    }

    /**
     * One author archive with a value; every author archive without one.
     *
     * @since 1.0.0
     */
    public function get_specificity(ConditionRuleDTO $rule): int
    {
        return Specificity::narrowed($rule->value, Specificity::OBJECT, Specificity::TYPE);
    }
}
