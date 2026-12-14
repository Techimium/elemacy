<?php

namespace Elemacy\Modules\FormBuilder\Fields;

use Elemacy\Modules\FormBuilder\Definition\Field;
use Elemacy\Modules\FormBuilder\Rendering\RenderContext;
use Elemacy\Modules\FormBuilder\Settings\Setting;
use Elemacy\Modules\FormBuilder\Submission\FieldResult;

defined('ABSPATH') || exit;

/**
 * A value sent without being shown. It starts as the authored value; a
 * script may change it (for example to a campaign code), so the submitted
 * value is kept, as plain single-line text.
 *
 * @since 1.0.0
 */
final class Hidden extends AbstractFieldType
{
    /**
     * Returns the Hidden field type's saved key.
     *
     * @since 1.0.0
     */
    public function key(): string
    {
        return 'hidden';
    }

    /**
     * Returns the Hidden field type's label.
     *
     * @since 1.0.0
     */
    public function label(): string
    {
        return __('Hidden', 'elemacy');
    }

    /**
     * Returns the Hidden field's value setting.
     *
     * @since 1.0.0
     */
    public function settings(): array
    {
        return [Setting::standard('field_value')];
    }

    /**
     * Returns the hidden layout, which has no visible wrapper.
     *
     * @since 1.0.0
     */
    public function layout(): string
    {
        return self::LAYOUT_HIDDEN;
    }

    /**
     * Returns the hidden input holding the authored value.
     *
     * @since 1.0.0
     */
    public function render_control(Field $field, RenderContext $context): string
    {
        return '<input' . RenderContext::attribute_string([
            'type' => 'hidden',
            'id' => $context->control_id($field),
            'name' => $context->name($field),
            'value' => $field->text('field_value'),
        ]) . '>';
    }

    /**
     * Validates the submitted value as text that is never required.
     *
     * @since 1.0.0
     */
    public function validate(Field $field, $raw): FieldResult
    {
        // Never required: the visitor cannot see or fill it.
        return parent::validate(new Field($field->id(), $field->type(), $field->label(), ['required' => ''] + $field->settings()), $raw);
    }
}
