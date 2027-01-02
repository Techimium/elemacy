<?php

namespace Elemacy\Modules\FormBuilder\Exceptions;

use Elemacy\Http\Exceptions\ValidationException;

defined('ABSPATH') || exit;

/**
 * The requested form does not exist or may not be used by this visitor.
 * Deliberately one message for every reason, so a response never reveals
 * which posts or forms exist.
 *
 * @since 1.0.0
 */
final class FormUnavailableException extends ValidationException
{
    /**
     * Creates the exception with its single public message and a 400 status.
     *
     * @since 1.0.0
     */
    public static function create(): self
    {
        return new self(__('This form is unavailable. Please refresh the page.', 'elemacy'), 400); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Plain-text JSON; the form runtime inserts it with textContent.
    }
}
