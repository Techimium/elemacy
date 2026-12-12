<?php

namespace Elemacy\Modules\FormBuilder\Fields;

use Elemacy\Modules\FormBuilder\Definition\Field;
use Elemacy\Modules\FormBuilder\Rendering\RenderContext;
use Elemacy\Modules\FormBuilder\Settings\Setting;
use Elemacy\Modules\FormBuilder\Submission\FieldResult;

defined('ABSPATH') || exit;

/**
 * A single checkbox to accept terms; required means it must be ticked.
 *
 * @since 1.0.0
 */
final class Acceptance extends AbstractFieldType
{
    /**
     * Stored value of a ticked acceptance box.
     *
     * @since 1.0.0
     */
    public const ACCEPTED     = 'yes';
    /**
     * Stored value of an acceptance box left unticked.
     *
     * @since 1.0.0
     */
    public const NOT_ACCEPTED = 'no';

    /**
     * Returns the Acceptance field type's saved key.
     *
     * @since 1.0.0
     */
    public function key(): string
    {
        return 'acceptance';
    }

    /**
     * Returns the Acceptance field type's label.
     *
     * @since 1.0.0
     */
    public function label(): string
    {
        return __('Acceptance', 'elemacy');
    }

    /**
     * Returns the Acceptance field's required, text and default state settings.
     *
     * @since 1.0.0
     */
    public function settings(): array
    {
        return [
            Setting::standard('required'),
            Setting::textarea('acceptance_text', __('Acceptance Text', 'elemacy'))->with_description(__('Links and basic formatting are allowed.', 'elemacy')),
            Setting::switcher('checked_by_default', __('Checked by Default', 'elemacy')),
        ];
    }

    /**
     * Returns the group layout used by the Acceptance field.
     *
     * @since 1.0.0
     */
    public function layout(): string
    {
        return self::LAYOUT_GROUP;
    }

    /**
     * Returns the checkbox and its acceptance text.
     *
     * @since 1.0.0
     */
    public function render_control(Field $field, RenderContext $context): string
    {
        $text = $field->text('acceptance_text');
        $id = $context->control_id($field);

        return '<span class="elemacy-form-option"><input' . RenderContext::attribute_string([
            'type' => 'checkbox',
            'id' => $id,
            'name' => $context->name($field),
            'value' => 'on',
            'required' => $field->is_required(),
            'checked' => Setting::ON === $field->setting('checked_by_default'),
            'aria-describedby' => $context->error_id($field),
        ]) . '><label for="' . esc_attr($id) . '">' . ('' !== $text ? wp_kses($text, self::allowed_html()) : esc_html__('I agree', 'elemacy')) . '</label></span>';
    }

    /**
     * Turns the submitted checkbox into yes or no, rejecting an unticked required box.
     *
     * @since 1.0.0
     */
    public function validate(Field $field, $raw): FieldResult
    {
        if (null === $raw || '' === $raw) {
            return $field->is_required() ? FieldResult::invalid(self::required_message()) : FieldResult::valid(self::NOT_ACCEPTED);
        }

        return 'on' === $raw ? FieldResult::valid(self::ACCEPTED) : FieldResult::invalid(self::invalid_message());
    }

    /**
     * Returns the value as Accepted or Not accepted.
     *
     * @since 1.0.0
     */
    public function format(Field $field, $value): string
    {
        return self::ACCEPTED === $value ? __('Accepted', 'elemacy') : __('Not accepted', 'elemacy');
    }

    /**
     * Inline tags only: the text sits inside a <label>.
     *
     * @since 1.0.0
     */
    private static function allowed_html(): array
    {
        $inline = ['class' => true];

        return [
            'a' => [
                'href' => true,
                'target' => true,
                'rel' => true,
                'class' => true,
            ],
            'strong' => $inline,
            'b' => $inline,
            'em' => $inline,
            'i' => $inline,
            'span' => $inline,
            'br' => [],
        ];
    }
}
