<?php

namespace Elemacy\Http\DTO;

defined('ABSPATH') || exit;

/**
 * Base class for simple data objects that can be filled from an array.
 *
 * @since 1.0.0
 */
class DTO
{
    /**
     * Creates an object, filling the properties that match the array keys.
     *
     * @since 1.0.0
     */
    public static function from_array(array $data)
    {
        $dto = new static();

        foreach ($data as $key => $value) {
            if (property_exists($dto, $key)) {
                $dto->$key = $value;
            }
        }

        return $dto;
    }
}
