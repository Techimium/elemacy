<?php

namespace Elemacy\Http;

defined('ABSPATH') || exit;

use Elemacy\Http\Contracts\RequestInterface;

/**
 * Reads and sanitizes the input of the current AJAX request.
 *
 * @since 1.0.0
 */
class SiteRequest implements RequestInterface
{
    /**
     * Values set on the request by code.
     *
     * @since 1.0.0
     *
     * @var array
     */
    protected $attributes = [];

    /**
     * Returns an input value by name, sanitized as text.
     *
     * @since 1.0.0
     */
    public function __get(string $name)
    {
        return $this->input($name);
    }

    /**
     * Sets a value on the request by name.
     *
     * @since 1.0.0
     */
    public function __set(string $name, $value)
    {
        $this->attributes[$name] = $value;
    }

    /**
     * Returns a new request object.
     *
     * @since 1.0.0
     */
    public static function instance()
    {
        return new static();
    }

    /**
     * Returns the values set on the request by code.
     *
     * @since 1.0.0
     */
    public function all()
    {
        return $this->attributes;
    }

    /**
     * Returns the set values unchanged, as input is sanitized when read.
     *
     * @since 1.0.0
     */
    public function clean()
    {
        // Attributes are set internally; raw input is sanitized per-field in input().
        return $this->all();
    }

    /**
     * Returns one input value, sanitized as text.
     *
     * @since 1.0.0
     */
    public function only(string $key)
    {
        return $this->input($key);
    }

    /**
     * Returns a set or submitted value sanitized by type, or the default.
     *
     * @since 1.0.0
     */
    public function input(string $key, $type = 'text', $default_value = null)
    {
        if (isset($this->attributes[$key])) {
            return Sanitizer::apply_rule($this->attributes[$key], $type);
        }

        $raw_value = $_POST[$key] ?? $_GET[$key] ?? null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash

        if (null === $raw_value) {
            return $default_value;
        }

        $unslashed = wp_unslash($raw_value);

        return Sanitizer::apply_rule($unslashed, $type);
    }

    /**
     * Checks whether a value exists for the key.
     *
     * @since 1.0.0
     */
    public function has(string $key)
    {
        return $this->input($key) !== null;
    }

    /**
     * Returns a text-sanitized input value with the given rule applied on top.
     *
     * @since 1.0.0
     */
    public function get(string $key, string $type, $default_value = null)
    {
        $value = $this->only($key) ?? $default_value;

        $value = Sanitizer::apply_rule($value, $type);

        return $value;
    }

    /**
     * Get a string value with sanitization applied.
     *
     * @since 1.0.0
     *
     * @param string      $key The key to retrieve.
     * @param string|null $default_value Default value if the key doesn't exist.
     * @return string|null
     */
    public function get_string(string $key, $default_value = null)
    {
        return $this->get($key, Sanitizer::TEXT, $default_value);
    }
}
