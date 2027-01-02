<?php

namespace Elemacy\Modules\FormBuilder\Submission;

defined('ABSPATH') || exit;

/**
 * What a field type made of one submitted value.
 *
 * @since 1.0.0
 */
final class FieldResult
{
    /**
     * State of an accepted value.
     *
     * @since 1.0.0
     */
    private const VALID   = 'valid';
    /**
     * State of a rejected value.
     *
     * @since 1.0.0
     */
    private const INVALID = 'invalid';
    /**
     * State of a field that submits no value.
     *
     * @since 1.0.0
     */
    private const NONE    = 'none';

    /**
     * Stores which of the three states the result is in.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $state;

    /**
     * Stores the sanitized value.
     *
     * @since 1.0.0
     *
     * @var string|string[]
     */
    private $value;
    /**
     * Stores the reason a value was rejected.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $message;

    /**
     * Sets up a result from its state, value and message.
     *
     * @since 1.0.0
     *
     * @param string          $state   One of the state constants.
     * @param string|string[] $value   The sanitized value.
     * @param string          $message The invalid reason.
     */
    private function __construct(string $state, $value = '', string $message = '')
    {
        $this->state = $state;
        $this->value = $value;
        $this->message = $message;
    }

    /**
     * The sanitized value actions receive.
     *
     * @since 1.0.0
     *
     * @param string|string[] $value
     */
    public static function valid($value): self
    {
        return new self(self::VALID, $value);
    }

    /**
     * A visitor-facing, plain-text reason shown next to the field.
     *
     * @since 1.0.0
     */
    public static function invalid(string $message): self
    {
        return new self(self::INVALID, '', $message);
    }

    /**
     * The field submits nothing (HTML content).
     *
     * @since 1.0.0
     */
    public static function none(): self
    {
        return new self(self::NONE);
    }

    /**
     * Checks that the value was not rejected.
     *
     * @since 1.0.0
     */
    public function is_valid(): bool
    {
        return self::INVALID !== $this->state;
    }

    /**
     * Checks whether there is an accepted value to keep.
     *
     * @since 1.0.0
     */
    public function has_value(): bool
    {
        return self::VALID === $this->state;
    }

    /**
     * Returns the sanitized value.
     *
     * @since 1.0.0
     *
     * @return string|string[]
     */
    public function value()
    {
        return $this->value;
    }

    /**
     * Returns the reason the value was rejected.
     *
     * @since 1.0.0
     */
    public function message(): string
    {
        return $this->message;
    }
}
