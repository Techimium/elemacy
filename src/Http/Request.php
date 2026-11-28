<?php

namespace Elemacy\Http;

use Elemacy\Http\Exceptions\ValidationException;
use Elemacy\Http\Validation\Validator;

defined('ABSPATH') || exit;

use Elemacy\Http\Contracts\RequestInterface;
use WP_REST_Request;

/**
 * Handles REST API request data abstraction for elemacy operations.
 *
 * @since 1.0.0
 * @api
 */
class Request implements RequestInterface
{
    /**
     * The request's input attributes.
     *
     * @since 1.0.0
     * @var array
     */
    protected $attributes = [];

    /**
     * Magic getter to retrieve request attributes.
     *
     * @since 1.0.0
     *
     * @param string $name The name of the attribute.
     * @return mixed|null The attribute value or null if not set.
     */
    public function __get(string $name)
    {
        return $this->attributes[$name] ?? null;
    }

    /**
     * Magic setter to set request attributes.
     *
     * @since 1.0.0
     *
     * @param string $name The name of the attribute.
     * @param mixed  $value The value to assign.
     * @return void
     */
    public function __set(string $name, $value)
    {
        $this->attributes[$name] = $value;
    }

    /**
     * Create a new Request instance from a WP_REST_Request.
     *
     * @since 1.0.0
     *
     * @param WP_REST_Request $request The WordPress REST request object.
     * @return self
     */
    public static function from_wp_rest_request(WP_REST_Request $request)
    {
        $instance = new static();

        $instance->attributes = array_merge($instance->attributes, $request->get_params(), $request->get_file_params());

        return $instance;
    }

    /**
     * Get the validation rules for the request.
     *
     * @since 1.0.0
     *
     * @return array
     */
    protected function rules()
    {
        return [];
    }

    /**
     * Get the sanitization filters for the request.
     *
     * @since 1.0.0
     *
     * @return array
     */
    protected function filters()
    {
        return [];
    }

    /**
     * Clean the request data.
     *
     * @since 1.0.0
     *
     * @return array
     */
    public function clean()
    {
        $validated = $this->validate($this->all(), $this->rules())->validated();
        $sanitized = $this->sanitize($validated, $this->filters())->get_sanitized_data();

        return $sanitized;
    }

    /**
     * Run the validation on the request data.
     *
     * @since 1.0.0
     *
     * @param array $data The request data.
     * @param array $rules The validation rules.
     * @throws ValidationException When the data fails a rule.
     *
     * @return Validator
     */
    protected function validate(array $data, array $rules)
    {
        $validator = Validator::make(
            $data,
            $rules
        );

        $validator->validate();

        return $validator;
    }

    /**
     * Run the sanitization on the data.
     *
     * @since 1.0.0
     *
     * @param array $data The request data.
     * @param array $filters The filters to apply.
     * @return Sanitizer
     */
    protected function sanitize(array $data, array $filters)
    {
        return Sanitizer::make($data, $filters);
    }

    /**
     * Get all input attributes.
     *
     * @since 1.0.0
     *
     * @return array
     */
    public function all()
    {
        if ($this->has('_method')) {
            $this->remove('_method');
        }

        return $this->attributes;
    }

    /**
     * Check if an attribute exists.
     *
     * @since 1.0.0
     *
     * @param string $key The key of the attribute.
     * @return bool
     */
    public function has(string $key)
    {
        return isset($this->attributes[$key]);
    }

    /**
     * Remove an attribute.
     *
     * @since 1.0.0
     *
     * @param string $key The key of the attribute.
     * @return void
     */
    public function remove(string $key)
    {
        unset($this->attributes[$key]);
    }

    /**
     * Get a single input attribute by key.
     *
     * @since 1.0.0
     *
     * @param string $key The key of the attribute.
     * @return mixed|null
     */
    public function only(string $key)
    {
        return $this->attributes[$key] ?? null;
    }

    /**
     * Alias for the `only()` method.
     *
     * @since 1.0.0
     *
     * @param string $key The key of the attribute.
     * @return mixed|null
     */
    public function input(string $key)
    {
        return $this->only($key);
    }

    /**
     * Get a value from the request with optional default and type casting.
     *
     * @since 1.0.0
     *
     * @param string $key The key to retrieve.
     * @param string $type Optional type to cast the result to: int, float, bool, string, array with proper sanitization.
     * @param mixed  $default_value Default value if the key doesn't exist.
     * @return mixed|null
     */
    public function get(string $key, string $type, $default_value = null)
    {
        $value = isset($this->attributes[$key]) ? $this->attributes[$key] : $default_value;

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
