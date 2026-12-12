<?php

namespace Elemacy\Conditions\Placeholders;

defined('ABSPATH') || exit;

use Elemacy\Conditions\BaseCondition;
use Elemacy\Conditions\DTO\ConditionRuleDTO;

/**
 * A Pro placeholder: lists a condition that only Pro implements, so users can
 * see what Pro adds. It declares a name, a label and a settings shape and
 * never contains the feature's logic.
 *
 * @since 1.0.0
 */
abstract class PlaceholderCondition extends BaseCondition
{
    /**
     * Returns false, as a placeholder never matches a request.
     *
     * @since 1.0.0
     */
    public function check(ConditionRuleDTO $rule): bool
    {
        return false;
    }

    /**
     * Returns true to mark the condition as a locked Pro placeholder.
     *
     * @since 1.0.0
     */
    public function is_placeholder(): bool
    {
        return true;
    }
}
