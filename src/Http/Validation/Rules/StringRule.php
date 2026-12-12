<?php

namespace Elemacy\Http\Validation\Rules;

defined('ABSPATH') || exit;

/**
 * Validates that the given value is a string.
 *
 * @since 1.0.0
 */
class StringRule extends BaseRule
{
    /**
     * Check for strict data type
     *
     * @since 1.0.0
     *
     * @var bool
     */
    protected $check_strict_data_type = true;

    /**
     * Determine if the value is a string.
     *
     * @since 1.0.0
     *
     * @return bool
     */
    public function validate_rule()
    {
        return is_string($this->value);
    }

    /**
     * Get the error message for a non-string value.
     *
     * @since 1.0.0
     *
     * @return string
     */
    public function get_error_message()
    {
        return sprintf(
            /* translators: %s: field name */
            __('The %s must be a string.', 'elemacy'),
            $this->key
        );
    }
}
