<?php

namespace Elemacy\Modules\FormBuilder\Fields;

use Elemacy\Modules\FormBuilder\Definition\Field;
use Elemacy\Modules\FormBuilder\Rendering\RenderContext;
use Elemacy\Modules\FormBuilder\Settings\Setting;
use Elemacy\Modules\FormBuilder\Submission\FieldResult;

defined('ABSPATH') || exit;

/**
 * Authored content shown between fields; it submits nothing.
 *
 * @since 1.0.0
 */
final class Html extends AbstractFieldType
{
    /**
     * Returns the HTML field type's saved key.
     *
     * @since 1.0.0
     */
    public function key(): string
    {
        return 'html';
    }

    /**
     * Returns the HTML field type's label.
     *
     * @since 1.0.0
     */
    public function label(): string
    {
        return __('HTML', 'elemacy');
    }

    /**
     * Returns the HTML field's content setting.
     *
     * @since 1.0.0
     */
    public function settings(): array
    {
        return [Setting::textarea('field_html', __('HTML', 'elemacy'))];
    }

    /**
     * Returns the content layout, which has no label or error slot.
     *
     * @since 1.0.0
     */
    public function layout(): string
    {
        return self::LAYOUT_CONTENT;
    }

    /**
     * Returns the authored HTML, filtered to safe post markup.
     *
     * @since 1.0.0
     */
    public function render_control(Field $field, RenderContext $context): string
    {
        $html = $field->setting('field_html', '');

        return wp_kses_post(is_string($html) ? $html : '');
    }

    /**
     * Ignores any submitted value, since the field submits nothing.
     *
     * @since 1.0.0
     */
    public function validate(Field $field, $raw): FieldResult
    {
        return FieldResult::none();
    }

    /**
     * Returns an empty string, since the field has no value.
     *
     * @since 1.0.0
     */
    public function format(Field $field, $value): string
    {
        return '';
    }
}
