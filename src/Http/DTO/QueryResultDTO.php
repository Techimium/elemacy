<?php

namespace Elemacy\Http\DTO;

defined('ABSPATH') || exit;

/**
 * A single live-search result for the elemacy_query control: the stored value and
 * the label shown in the dropdown.
 *
 * @since 1.0.0
 */
class QueryResultDTO extends DTO
{
    /**
     * Value stored when the result is selected.
     *
     * @since 1.0.0
     *
     * @var int|string
     */
    public $id = 0;

    /**
     * Label shown for the result in the dropdown.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $text = '';

    /**
     * Returns the result as an array of ID and label.
     *
     * @since 1.0.0
     *
     * @return array{id: int|string, text: string}
     */
    public function to_array(): array
    {
        return [
            'id'   => $this->id,
            'text' => $this->text,
        ];
    }

    /**
     * Serialize a list of results to the plain `[{id, text}, ...]` shape select2 expects.
     *
     * @since 1.0.0
     *
     * @param iterable $results QueryResultDTO instances.
     *
     * @return array<int, array{id: int|string, text: string}>
     */
    public static function to_arrays(iterable $results): array
    {
        $out = [];

        foreach ($results as $result) {
            if ($result instanceof static) {
                $out[] = $result->to_array();
            }
        }

        return $out;
    }
}
