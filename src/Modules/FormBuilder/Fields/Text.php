<?php

namespace Elemacy\Modules\FormBuilder\Fields;

defined('ABSPATH') || exit;

/**
 * A single line text field.
 *
 * @since 1.0.0
 */
final class Text extends AbstractFieldType
{
    /**
     * Returns the Text field type's saved key.
     *
     * @since 1.0.0
     */
    public function key(): string
    {
        return 'text';
    }

    /**
     * Returns the Text field type's label.
     *
     * @since 1.0.0
     */
    public function label(): string
    {
        return __('Text', 'elemacy');
    }
}
