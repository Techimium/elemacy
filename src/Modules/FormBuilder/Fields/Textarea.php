<?php

namespace Elemacy\Modules\FormBuilder\Fields;

use Elemacy\Modules\FormBuilder\Definition\Field;
use Elemacy\Modules\FormBuilder\Rendering\RenderContext;
use Elemacy\Modules\FormBuilder\Submission\FieldResult;

defined('ABSPATH') || exit;

/**
 * Multi-line text; the only built-in type whose value may contain line breaks.
 *
 * @since 1.0.0
 */
final class Textarea extends AbstractFieldType
{
    /**
     * Returns the Textarea field type's saved key.
     *
     * @since 1.0.0
     */
    public function key(): string
    {
        return 'textarea';
    }

    /**
     * Returns the Textarea field type's label.
     *
     * @since 1.0.0
     */
    public function label(): string
    {
        return __('Textarea', 'elemacy');
    }

    /**
     * Returns an empty textarea of five rows.
     *
     * @since 1.0.0
     */
    public function render_control(Field $field, RenderContext $context): string
    {
        return '<textarea' . $context->attributes($field, ['rows' => 5] + $this->input_attributes($field)) . '></textarea>';
    }

    /**
     * Reports that the value may contain line breaks.
     *
     * @since 1.0.0
     */
    protected function allows_line_breaks(): bool
    {
        return true;
    }

    /**
     * Sanitizes the value while keeping its line breaks.
     *
     * @since 1.0.0
     */
    protected function check(Field $field, string $value): FieldResult
    {
        return FieldResult::valid(sanitize_textarea_field($value));
    }
}
