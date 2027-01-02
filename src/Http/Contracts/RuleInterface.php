<?php

namespace Elemacy\Http\Contracts;

defined('ABSPATH') || exit;

/**
 * Contract for validation rule.
 *
 * @since 1.0.0
 */
interface RuleInterface
{
    /**
     * Check the validity.
     *
     * @since 1.0.0
     *
     * @return bool
     */
    public function is_valid();

    /**
     * Get the error message.
     *
     * @since 1.0.0
     *
     * @return string
     */
    public function get_error_message();

    /**
     * Get the value.
     *
     * @since 1.0.0
     *
     * @return string
     */
    public function get_value();

    /**
     * Check if the rule is for a specific data type.
     *
     * @since 1.0.0
     */
    public function is_check_strict_data_type();
}
