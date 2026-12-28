<?php

namespace Elemacy\Http;

defined('ABSPATH') || exit;

use Elemacy\Http\Exceptions\HttpException;
use Elemacy\Http\Exceptions\ValidationException;
use Throwable;

/**
 * Turns exceptions thrown by controllers into REST responses.
 *
 * @since 1.0.0
 */
class ApiExceptionHandler
{
    /**
     * Converts a controller-thrown exception into a REST response.
     *
     * @since 1.0.0
     *
     * @param Throwable $exception The exception raised while handling the request.
     * @return Response
     */
    public static function get_response(Throwable $exception)
    {
        if ($exception instanceof ValidationException) {
            $response = [
                'message' => static::plain_message($exception),
                'errors' => $exception->get_errors(),
            ];

            return (new Response())->json($response, Response::UNPROCESSABLE_ENTITY);
        }

        return static::fallback_response($exception);
    }

    /**
     * Builds the response for any non-ValidationException. HttpExceptions carry
     * a deliberate, client-safe message and status; everything else is logged
     * and replaced with a generic message.
     *
     * @since 1.0.0
     *
     * @param Throwable $exception The exception raised while handling the request.
     * @return Response
     */
    protected static function fallback_response(Throwable $exception)
    {
        // HttpExceptions are deliberate, client-facing errors carrying a
        // translated message and an HTTP status, so surface them as-is.
        if ($exception instanceof HttpException) {
            $status_code = (int) $exception->getCode();

            if ($status_code < 100 || $status_code > 599) {
                $status_code = Response::INTERNAL_SERVER_ERROR;
            }

            return (new Response())->json(['message' => static::plain_message($exception)], $status_code);
        }

        // Anything else is unexpected — never leak the raw message (it can carry
        // class names, paths, or third-party detail). Log it for debugging and
        // return a generic message.
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('[Elemacy] ' . get_class($exception) . ': ' . $exception->getMessage()); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
        }

        return (new Response())->json(
            ['message' => __('Something went wrong. Please try again.', 'elemacy')],
            Response::INTERNAL_SERVER_ERROR
        );
    }

    /**
     * An exception's message as plain text for a JSON body. Messages are
     * escaped where they are thrown, as WordPress coding standards require,
     * but JSON is not HTML: the admin app escapes on display, so an escaped
     * apostrophe in a translation would show as "&#039;".
     *
     * @since 1.0.0
     */
    public static function plain_message(Throwable $exception): string
    {
        return wp_specialchars_decode($exception->getMessage(), ENT_QUOTES);
    }
}
