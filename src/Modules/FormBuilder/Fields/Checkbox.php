<?php

namespace Elemacy\Modules\FormBuilder\Fields;

use Elemacy\Modules\FormBuilder\Definition\Field;
use Elemacy\Modules\FormBuilder\Rendering\RenderContext;

defined('ABSPATH') || exit;

/**
 * Several options, any number ticked. Required means at least one: no box
 * carries the required attribute (the browser would demand every one); the
 * form runtime checks the group instead.
 *
 * @since 1.0.0
 */
final class Checkbox extends AbstractChoiceFieldType
{
    /**
     * Returns the Checkbox field type's saved key.
     *
     * @since 1.0.0
     */
    public function key(): string
    {
        return 'checkbox';
    }

    /**
     * Returns the Checkbox field type's label.
     *
     * @since 1.0.0
     */
    public function label(): string
    {
        return __('Checkbox', 'elemacy');
    }

    /**
     * Returns one checkbox per authored option.
     *
     * @since 1.0.0
     */
    public function render_control(Field $field, RenderContext $context): string
    {
        return Radio::options_markup($field, $context, 'checkbox', true);
    }

    /**
     * Reports that several options may be ticked.
     *
     * @since 1.0.0
     */
    protected function is_multiple(): bool
    {
        return true;
    }
}
