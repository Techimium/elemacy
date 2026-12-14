<?php

namespace Elemacy\Modules\FormBuilder\Fields;

use Elemacy\Modules\FormBuilder\Definition\Field;
use Elemacy\Modules\FormBuilder\Rendering\RenderContext;
use Elemacy\Modules\FormBuilder\Settings\Setting;

defined('ABSPATH') || exit;

/**
 * A drop-down. A placeholder becomes an empty first choice, so a required
 * select left on it fails, in the browser and on the server.
 *
 * @since 1.0.0
 */
final class Select extends AbstractChoiceFieldType
{
    /**
     * Returns the Select field type's saved key.
     *
     * @since 1.0.0
     */
    public function key(): string
    {
        return 'select';
    }

    /**
     * Returns the Select field type's label.
     *
     * @since 1.0.0
     */
    public function label(): string
    {
        return __('Select', 'elemacy');
    }

    /**
     * Returns the Select field's placeholder, required and options settings.
     *
     * @since 1.0.0
     */
    public function settings(): array
    {
        return [Setting::standard('placeholder'), Setting::standard('required'), Setting::standard('options')];
    }

    /**
     * Returns the labelled single control layout used by the drop-down.
     *
     * @since 1.0.0
     */
    public function layout(): string
    {
        return self::LAYOUT_FIELD;
    }

    /**
     * Returns the drop-down, with the placeholder as an empty first choice.
     *
     * @since 1.0.0
     */
    public function render_control(Field $field, RenderContext $context): string
    {
        $html = '<select' . $context->attributes($field) . '>';
        $placeholder = $field->text('placeholder');

        if ('' !== $placeholder) {
            $html .= '<option value="">' . esc_html($placeholder) . '</option>';
        }

        foreach (self::choices($field) as $choice) {
            $html .= '<option value="' . esc_attr($choice['value']) . '">' . esc_html($choice['label']) . '</option>';
        }

        return $html . '</select>';
    }
}
