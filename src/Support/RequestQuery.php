<?php

namespace Elemacy\Support;

defined('ABSPATH') || exit;

/**
 * The URL parameters that content reads, such as the Request Parameter tag.
 * Normally the request's own query string; while a loop renders a later page
 * through AJAX, the query string of the page the items join, so they read
 * what the first page read. `$_GET` itself is never changed.
 *
 * @since 1.0.0
 */
final class RequestQuery
{
    /**
     * The longest page query string taken, in bytes.
     *
     * @since 1.0.0
     */
    public const MAX_LENGTH = 2048;

    /**
     * The most parameters taken from a page query string.
     *
     * @since 1.0.0
     */
    public const MAX_KEYS = 20;

    /**
     * The parameters in force while a page's items render, or null outside.
     *
     * @since 1.0.0
     *
     * @var array<string, string>|null
     */
    private static ?array $override = null;

    /**
     * Returns the URL parameters, unslashed and unsanitized: a reader
     * sanitizes the value it prints.
     *
     * @since 1.0.0
     *
     * @return array<string, mixed>
     */
    public static function params(): array
    {
        if (null !== self::$override) {
            return self::$override;
        }

        return wp_unslash($_GET); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only display of URL parameters; readers sanitize.
    }

    /**
     * Runs $callback with $params as the URL parameters, then restores the
     * previous ones, even when it throws.
     *
     * @since 1.0.0
     *
     * @param array<string, string> $params
     * @param callable(): mixed     $callback
     * @return mixed What $callback returns.
     */
    public static function within(array $params, callable $callback)
    {
        $previous = self::$override;
        self::$override = $params;

        try {
            return $callback();
        } finally {
            self::$override = $previous;
        }
    }

    /**
     * Parses a page's query string (with or without its leading "?"), at most
     * MAX_LENGTH bytes and MAX_KEYS parameters. Only plain values are kept:
     * a parameter written as an array is dropped.
     *
     * @since 1.0.0
     *
     * @return array<string, string>
     */
    public static function from_search(string $search): array
    {
        $search = ltrim($search, '?');

        if ('' === $search || strlen($search) > self::MAX_LENGTH) {
            return [];
        }

        $parsed = [];
        parse_str($search, $parsed);

        $params = [];

        foreach ($parsed as $key => $value) {
            if (count($params) >= self::MAX_KEYS) {
                break;
            }
            if (is_string($value)) {
                $params[(string) $key] = $value;
            }
        }

        return $params;
    }
}
