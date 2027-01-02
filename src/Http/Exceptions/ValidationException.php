<?php

namespace Elemacy\Http\Exceptions;

defined('ABSPATH') || exit;

use Elemacy\Http\Response;
use Exception;

/**
 * Exception thrown when validation fails.
 *
 * @since 1.0.0
 */
class ValidationException extends Exception
{
    /**
     * Stores the validation errors.
     *
     * @since 1.0.0
     *
     * @var array<string>
     */
    protected $errors;

    /**
     * Creates a validation exception carrying the given errors.
     *
     * @since 1.0.0
     *
     * @return static
     */
    public static function with_errors(array $errors, string $message = 'Validation failed!')
    {
        $code = Response::UNPROCESSABLE_ENTITY;
        $instance = new static($message, $code);
        $instance->errors = $errors;
        return $instance;
    }

    /**
     * Returns the validation errors.
     *
     * @since 1.0.0
     */
    public function get_errors()
    {
        return $this->errors;
    }
}
