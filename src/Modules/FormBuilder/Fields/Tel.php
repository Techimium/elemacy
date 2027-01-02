<?php

namespace Elemacy\Modules\FormBuilder\Fields;

defined('ABSPATH') || exit;

/**
 * A phone number. Formats vary by country, so any single line is accepted.
 *
 * @since 1.0.0
 */
final class Tel extends AbstractFieldType
{
    /**
     * Returns the Tel field type's saved key.
     *
     * @since 1.0.0
     */
    public function key(): string
    {
        return 'tel';
    }

    /**
     * Returns the Tel field type's label.
     *
     * @since 1.0.0
     */
    public function label(): string
    {
        return __('Tel', 'elemacy');
    }

    /**
     * Returns the tel input type.
     *
     * @since 1.0.0
     */
    protected function input_type(): string
    {
        return 'tel';
    }
}
