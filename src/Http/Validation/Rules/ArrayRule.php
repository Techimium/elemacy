<?php

namespace Elemacy\Http\Validation\Rules;

defined('ABSPATH') || exit;

/**
 * Validates that a value is an array.
 *
 * @since 1.0.0
 */
class ArrayRule extends BaseRule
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
     * Check if the value is a valid array.
     *
     * @since 1.0.0
     *
     * @return bool
     */
    public function validate_rule()
    {
        return is_array($this->value);
    }

    /**
     * Get the error message for an invalid array value.
     *
     * @since 1.0.0
     *
     * @return string
     */
    public function get_error_message()
    {
        return sprintf(
            /* translators: %s: field name */
            __('The %s must be an array.', 'elemacy'),
            $this->key
        );
    }
}
