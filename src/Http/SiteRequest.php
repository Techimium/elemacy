<?php

namespace Elemacy\Http;

defined('ABSPATH') || exit;

use Elemacy\Http\Contracts\RequestInterface;

/**
 * @internal
 */
class SiteRequest implements RequestInterface
{
    protected $attributes = [];

    public function __get(string $name)
    {
        return $this->input($name);
    }

    public function __set(string $name, $value)
    {
        $this->attributes[$name] = $value;
    }

    public static function instance()
    {
        return new static();
    }

    public function all()
    {
        return $this->attributes;
    }

    public function clean()
    {
        // Attributes are set internally; raw input is sanitized per-field in input().
        return $this->all();
    }

    public function only(string $key)
    {
        return $this->input($key);
    }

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

    public function has(string $key)
    {
        return $this->input($key) !== null;
    }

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
