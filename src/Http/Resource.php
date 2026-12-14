<?php

namespace Elemacy\Http;

defined('ABSPATH') || exit;

/**
 * Base class that shapes a piece of data for an API response.
 *
 * @since 1.0.0
 */
abstract class Resource // phpcs:ignore PHPCompatibility.Keywords.ForbiddenNamesAsDeclared.resourceFound -- soft-reserved only; never hard-reserved through PHP 8.x.
{
    /**
     * Data being shaped by this resource.
     *
     * @since 1.0.0
     *
     * @var mixed
     */
    protected $resource;

    /**
     * Wraps the data, turning an array into an object first.
     *
     * @since 1.0.0
     */
    public function __construct($resource_data)
    {
        if (is_array($resource_data)) {
            $this->resource = (object) $resource_data;
        } else {
            $this->resource = $resource_data;
        }
    }

    /**
     * Returns the data as the array to send in the response.
     *
     * @since 1.0.0
     */
    abstract public function to_array();

    /**
     * Create a new resource instance, or return null if the resource is null.
     *
     * @since 1.0.0
     *
     * @param mixed $resource_data The resource to create a new instance of.
     *
     * @return array|null
     */
    public static function make($resource_data)
    {
        if ($resource_data === null) {
            return null;
        }

        return (new static($resource_data))->to_array();
    }

    /**
     * Converts an iterable of resources into an array of resource
     * representations.
     *
     * @since 1.0.0
     *
     * @param iterable $resources The iterable of resources to convert.
     *
     * @return array The array of resource representations.
     */
    public static function collection($resources)
    {
        $data = [];

        if (empty($resources)) {
            return $data;
        }

        foreach ($resources as $resource) {
            $data[] = (new static($resource))->to_array();
        }

        return $data;
    }

    /**
     * Check if a property exists on the underlying resource.
     *
     * @since 1.0.0
     *
     * @param string $name The name of the property to check.
     *
     * @return bool True if the property exists, false otherwise.
     */
    public function __isset($name)
    {
        return isset($this->resource->$name);
    }

    /**
     * Dynamically pass properties of the underlying resource to the caller.
     *
     * @since 1.0.0
     *
     * @param string $name The name of the property to access.
     *
     * @return mixed The value of the accessed property.
     */
    public function __get($name)
    {
        return $this->resource->$name ?? null;
    }

    /**
     * Dynamically pass method calls of the underlying resource to the caller.
     *
     * @since 1.0.0
     *
     * @param string $method The name of the method to access.
     * @param array  $args The arguments to pass to the method.
     *
     * @return mixed The return value of the accessed method.
     */
    public function __call($method, $args)
    {
        return $this->resource->$method(...$args);
    }
}
