<?php

namespace Elemacy\Http\Contracts;

defined('ABSPATH') || exit;

/**
 * Contract for interacting with an HTTP request in a normalized way.
 *
 * @since 1.0.0
 * @api
 */
interface RequestInterface
{
    /**
     * Get all request input attributes.
     *
     * @since 1.0.0
     *
     * @return array
     */
    public function all();

    /**
     * Get all request input attributes with proper validation and sanitization.
     *
     * @since 1.0.0
     *
     * @return array
     */
    public function clean();

    /**
     * Get a single attribute by key.
     *
     * @since 1.0.0
     *
     * @param string $key The key to retrieve.
     * @return mixed|null
     */
    public function only(string $key);

    /**
     * Alias of `only()`. Get input value by key.
     *
     * @since 1.0.0
     *
     * @param string $key The key to retrieve.
     * @return mixed|null
     */
    public function input(string $key);

    /**
     * Get a value from the request with optional default and type casting.
     *
     * @since 1.0.0
     *
     * @param string $key The key to retrieve.
     * @param string $type type to cast the result to: int, float, bool, string, array with proper sanitization.
     * @param mixed  $default_value Default value if the key doesn't exist.
     * @return mixed
     */
    public function get(string $key, string $type, $default_value = null);

    /**
     * Check if the request has the provided key
     *
     * @since 1.0.0
     *
     * @param string $key
     * @return bool
     */
    public function has(string $key);

    /**
     * Get a string value.
     *
     * @since 1.0.0
     *
     * @param string      $key The key to retrieve.
     * @param string|null $default_value Default value if the key doesn't exist.
     * @return string
     */
    public function get_string(string $key, $default_value = null);
}
