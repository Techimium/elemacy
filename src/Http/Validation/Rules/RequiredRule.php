<?php

namespace Elemacy\Http\Validation\Rules;

defined('ABSPATH') || exit;

/**
 * Validates that a value is present and not null.
 *
 * @since 1.0.0
 */
class RequiredRule extends BaseRule
{
    /**
     * Determine if the value is present.
     *
     * @since 1.0.0
     *
     * @return bool
     */
    public function validate_rule()
    {
        if (is_array($this->value)) {
            return count($this->value) > 0;
        }

        return !is_null($this->value) && $this->value !== '';
    }

    /**
     * Get the error message for a missing required field.
     *
     * @since 1.0.0
     *
     * @return string
     */
    public function get_error_message()
    {
        return sprintf(
            /* translators: %s: field name */
            __('The %s field is required.', 'elemacy'),
            $this->key
        );
    }

    /**
     * Returns false so that empty values are still checked.
     *
     * @since 1.0.0
     */
    protected function ignore_rule_check()
    {
        return false;
    }
}
