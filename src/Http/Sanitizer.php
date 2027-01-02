<?php

namespace Elemacy\Http;

defined('ABSPATH') || exit;

use InvalidArgumentException;

/**
 * Class Sanitizer.
 *
 * @since 1.0.0
 */
class Sanitizer
{
    /**
     * Trim the value.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const TRIM = 'trim';

    /**
     * Sanitize the value as text.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const TEXT = 'text';

    /**
     * Sanitize the rich text content.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const RICH_TEXT = 'rich-text';

    /**
     * Sanitize the value as textarea.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const TEXTAREA = 'textarea';

    /**
     * Sanitize the value as email.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const EMAIL = 'email';

    /**
     * Sanitize the value as username.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const USERNAME = 'username';

    /**
     * Sanitize the value as url.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const URL = 'url';

    /**
     * Sanitize the value as key.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const KEY = 'key';

    /**
     * Sanitize the value as title.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const TITLE = 'title';

    /**
     * Sanitize the value as file name.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const FILE_NAME = 'file-name';

    /**
     * Sanitize the value as mime type.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const MIME_TYPE = 'mime-type';

    /**
     * Sanitize the value as int.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const INT = 'int';

    /**
     * Sanitize the value as int.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const FLOAT = 'float';

    /**
     * Sanitize the value as double.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const DOUBLE = 'double';

    /**
     * Sanitize the value as money prepared for storage.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const MONEY = 'money';

    /**
     * Sanitize the value as boolean.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const BOOL = 'bool';

    /**
     * Sanitize the value as array.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const ARRAY = 'array';

    /**
     * Sanitize the value as an array, recursively cleaning every string leaf
     * with sanitize_text_field() while leaving non-string leaves (numbers,
     * bools, nested arrays with array-valued params like checkbox lists) untouched.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const ARRAY_DEEP = 'array-deep';

    /**
     * Sanitize the value as date.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const DATE = 'date';

    /**
     * Sanitize the value as datetime.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public const DATETIME = 'datetime';

    /**
     * Input data.
     *
     * @since 1.0.0
     *
     * @var array<key:int,value:mixed>
     */
    protected $data;

    /**
     * Sanitized data.
     *
     * @since 1.0.0
     *
     * @var array<key:int,value:mixed>
     */
    protected $sanitized_data = [];

    /**
     * Sanitization rules.
     *
     * @since 1.0.0
     *
     * @var array<key:int,value:mixed>
     */
    protected $rules;

    /**
     * Create a new Sanitizer instance.
     *
     * @since 1.0.0
     *
     * @param array $data
     * @param array $rules
     */
    public function __construct(array $data = [], array $rules = [])
    {
        $this->data = $data;
        $this->rules = $rules;

        $this->run_sanitizer();
    }

    /**
     * Get the sanitized data.
     *
     * @since 1.0.0
     *
     * @return array
     */
    public function get_sanitized_data()
    {
        return $this->sanitized_data;
    }

    /**
     * Sanitize the data.
     *
     * @since 1.0.0
     *
     * @param array $data
     * @param array $rules
     *
     * @return static
     */
    public static function make(array $data = [], array $rules = [])
    {
        return new static($data, $rules);
    }

    /**
     * Run sanitizer
     *
     * @since 1.0.0
     *
     * @return void
     */
    protected function run_sanitizer()
    {
        foreach ($this->rules as $key => $rule) {
            $key_segments = explode('.', $key);
            $this->traverse_and_sanitize($this->data, $key_segments, [], $rule);
        }
    }

    /**
     * Recursively traverses the input data structure according to a dot-notated rule key,
     * handling wildcard segments (e.g., *) to apply sanitization rules at dynamic levels.
     *
     * @since 1.0.0
     *
     * @param mixed  $current_data               The current level of data being inspected. This is a portion
     *                                           of the original data array.
     *
     * @param array  $key_segments               The remaining parts (split by '.') of the rule key that
     *                                           still need to be resolved, e.g. 'items.*.id' is ['items', '*', 'id'].
     *
     * @param array  $traversed_path_stack       The stack of key_segments already traversed so far. This is used
     *                                           to reconstruct the current dot-notated key (e.g., 'items.0.id')
     *                                           for both error messages and setting validated values.
     *
     * @param string $rule                      A sanitization rule to apply on the current data.
     *
     * @return void
     */
    protected function traverse_and_sanitize($current_data, $key_segments, $traversed_path_stack, $rule)
    {
        // when all segments have been traversed.
        if (empty($key_segments)) {
            $this->set_sanitized_data($traversed_path_stack, static::apply_rule($current_data, $rule, $this->data));
            return;
        }

        $segment = array_shift($key_segments);
        if ($segment === '*') {
            if (!is_array($current_data)) {
                $this->set_sanitized_data($traversed_path_stack, static::apply_rule($current_data, static::ARRAY, $this->data));
                return;
            }

            foreach ($current_data as $index => $item) {
                $this->traverse_and_sanitize(
                    $item,
                    $key_segments,
                    array_merge($traversed_path_stack, [$index]),
                    $rule
                );
            }
        } elseif (is_array($current_data) && array_key_exists($segment, $current_data)) {
            $this->traverse_and_sanitize(
                $current_data[$segment],
                $key_segments,
                array_merge($traversed_path_stack, [$segment]),
                $rule
            );
        }
    }

    /**
     * Set the sanitized data using a series of keys to traverse the nested array structure.
     *
     * @since 1.0.0
     *
     * @param array $keys An array of keys representing the path in the nested array structure.
     * @param mixed $value The value to set at the specified path in the sanitized data array.
     *
     * @return void
     */
    protected function set_sanitized_data($keys, $value)
    {
        $ref = &$this->sanitized_data;

        foreach ($keys as $key) {
            if (!isset($ref[$key])) {
                $ref[$key] = [];
            }
            $ref = &$ref[$key];
        }

        $ref = $value;
    }

    /**
     * Apply sanitization.
     *
     * @since 1.0.0
     *
     * @param mixed                $value
     * @param string|Callable|null $type
     * @param array                $data
     * @return mixed
     */
    public static function apply_rule($value, $type, array $data = [])
    {
        // For the null values, we don't need to sanitize them.
        if (is_null($value)) {
            return null;
        }

        if (is_null($type)) {
            throw new InvalidArgumentException(esc_html__('The rule type cannot be null.', 'elemacy'));
        }

        switch ($type) {
            case static::TRIM:
                $value = trim($value);
                break;
            case static::TEXT:
                $value = sanitize_text_field($value);
                break;
            case static::RICH_TEXT:
                $value = wp_kses_post($value);
                break;
            case static::TEXTAREA:
                $value = sanitize_textarea_field($value);
                break;
            case static::EMAIL:
                $value = sanitize_email($value);
                break;
            case static::USERNAME:
                $value = sanitize_user($value);
                break;
            case static::URL:
                $value = sanitize_url($value);
                break;
            case static::KEY:
                $value = sanitize_key($value);
                break;
            case static::TITLE:
                $value = sanitize_title($value);
                break;
            case static::FILE_NAME:
                $value = sanitize_file_name($value);
                break;
            case static::MIME_TYPE:
                $value = sanitize_mime_type($value);
                break;
            case static::INT:
                $value = (int) $value;
                break;
            case static::FLOAT:
            case static::DOUBLE:
                $value = (float) $value;
                break;
            case static::BOOL:
                $value = (bool) $value;
                break;
            case static::ARRAY:
                if (is_array($value)) {
                    break;
                }

                if (empty($value)) {
                    $value = [];
                    break;
                }

                if (static::is_valid_json($value)) {
                    $value = json_decode($value, true);
                    break;
                }

                if (is_object($value)) {
                    $value = (array) $value;
                    break;
                }

                // Anything else (a plain string, int, bool, …) is wrapped as a
                // single-element array. PHP-serialized strings are intentionally
                // NOT unserialized here: this rule runs on untrusted request
                // input (including guest endpoints), and unserialize() on
                // attacker-controlled data is a PHP object-injection vector.
                // Real clients send JSON or an actual array; nothing legitimate
                // arrives PHP-serialized.
                $value = [$value];
                break;
            case static::ARRAY_DEEP:
                $value = static::apply_rule($value, static::ARRAY, $data);
                $value = map_deep(
                    $value,
                    static function ($leaf) {
                        return is_string($leaf) ? sanitize_text_field($leaf) : $leaf;
                    }
                );
                break;
            case static::MONEY:
                $value = round((float) preg_replace('/[^0-9.\-]/', '', (string) $value), 2);
                break;
            case static::DATE:
                // Only scalars can hold a date string; an array/object here is
                // malformed input (and would fatal strtotime() on PHP 8).
                if (!is_scalar($value) || empty($value) || strtotime((string) $value) === false) {
                    return null;
                }

                $value = gmdate('Y-m-d', strtotime((string) $value));
                break;
            case static::DATETIME:
                if (!is_scalar($value) || empty($value) || strtotime((string) $value) === false) {
                    return null;
                }

                $value = gmdate('Y-m-d H:i:s', strtotime((string) $value));
                break;
            default:
                if (is_callable($type)) {
                    $value = $type($value, $data);
                } else {
                    throw new InvalidArgumentException(esc_html__('Provide valid rule type.', 'elemacy'));
                }
                break;
        }

        return $value;
    }
    /**
     * Check if a string is valid JSON.
     *
     * @since 1.0.0
     *
     * @param mixed $value
     * @return bool
     */
    protected static function is_valid_json($value)
    {
        if (!is_string($value)) {
            return false;
        }

        json_decode($value);
        return json_last_error() === JSON_ERROR_NONE;
    }
}
