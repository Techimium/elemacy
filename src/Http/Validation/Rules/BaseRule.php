<?php

namespace Elemacy\Http\Validation\Rules;

defined('ABSPATH') || exit;

use Elemacy\Http\Contracts\RuleInterface;

/**
 * Abstract base class for validation rules.
 *
 * @since 1.0.0
 */
abstract class BaseRule implements RuleInterface
{
    /**
     * Check for strict data type
     *
     * @since 1.0.0
     *
     * @var bool
     */
    protected $check_strict_data_type = false;

    /**
     * The field key being validated.
     *
     * @since 1.0.0
     *
     * @var string|null
     */
    protected $key;

    /**
     * The value to validate.
     *
     * @since 1.0.0
     *
     * @var mixed
     */
    protected $value;

    /**
     * The value/values for specific rule.
     *
     * @since 1.0.0
     *
     * @var mixed
     */
    protected $rule_value;

    /**
     * All applied rules for validation.
     *
     * @since 1.0.0
     *
     * @var mixed
     */
    protected $all_applied_rules;

    /**
     * The input data.
     *
     * @since 1.0.0
     *
     * @var array
     */
    protected $data;

    /**
     * Create a new rule instance.
     *
     * @since 1.0.0
     *
     * @param string|null $key   The field name.
     * @param mixed       $value The value to validate.
     * @param mixed       $rule_value The value to that can be passed to the rule.
     * @param array       $data  The input data.
     * @param array       $all_applied_rules  All applied rules.
     */
    public function __construct($key = null, $value = null, $rule_value = null, $data = [], $all_applied_rules = [])
    {
        $this->key = $key;
        $this->value = $value;
        $this->rule_value = $rule_value;
        $this->data = $data;
        $this->all_applied_rules = $all_applied_rules;
    }

    /**
     * Set the field key.
     *
     * @since 1.0.0
     *
     * @param string $key
     * @return void
     */
    public function set_key(string $key)
    {
        $this->key = $key;
    }

    /**
     * Set the value to validate.
     *
     * @since 1.0.0
     *
     * @param mixed $value
     * @return void
     */
    public function set_value($value)
    {
        $this->value = $value;
    }

    /**
     * Get the value.
     *
     * @since 1.0.0
     *
     * @return string
     */
    public function get_value()
    {
        return $this->value;
    }

    /**
     * Check if the rule is for a specific data type.
     *
     * @since 1.0.0
     *
     * @return bool
     */
    public function is_check_strict_data_type()
    {
        return $this->check_strict_data_type;
    }

    /**
     * Determine if the value is valid.
     *
     * @since 1.0.0
     *
     * @return bool
     */
    public function is_valid()
    {
        if ($this->ignore_rule_check()) {
            return true;
        }

        return $this->validate_rule();
    }

    /**
     * Ignore rule check if value is empty
     *
     * @since 1.0.0
     *
     * @return bool
     */
    protected function ignore_rule_check()
    {
        return $this->value === null;
    }

    /**
     * Validate the rule with desired value.
     *
     * @since 1.0.0
     *
     * @return bool
     */
    abstract public function validate_rule();

    /**
     * Get the error message for this rule.
     *
     * @since 1.0.0
     *
     * @return string
     */
    public function get_error_message()
    {
        return sprintf(
            /* translators: %s: field name */
            __('The %s field is invalid.', 'elemacy'),
            $this->key
        );
    }
}
