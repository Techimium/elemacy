<?php

namespace Elemacy\Modules\FormBuilder\Fields;

use Elemacy\Modules\FormBuilder\Contracts\FieldTypeInterface;
use Elemacy\Modules\FormBuilder\Definition\Field;
use Elemacy\Modules\FormBuilder\Rendering\RenderContext;
use Elemacy\Modules\FormBuilder\Settings\Setting;
use Elemacy\Modules\FormBuilder\Submission\FieldResult;

defined('ABSPATH') || exit;

/**
 * A single-value text-like field: an <input> of input_type(), the required
 * rule, and rejection of oversized values, NUL bytes and (unless
 * allows_line_breaks()) line breaks, which could otherwise reach mail
 * headers. Subclasses check the trimmed, non-empty value in check().
 *
 * @since 1.0.0
 */
abstract class AbstractFieldType implements FieldTypeInterface
{
    /**
     * Longest submitted value accepted, in bytes.
     *
     * @since 1.0.0
     */
    public const MAX_LENGTH = 16384;

    /**
     * Returns the placeholder and required settings.
     *
     * @since 1.0.0
     */
    public function settings(): array
    {
        return [Setting::standard('placeholder'), Setting::standard('required')];
    }

    /**
     * Returns the labelled single control layout.
     *
     * @since 1.0.0
     */
    public function layout(): string
    {
        return self::LAYOUT_FIELD;
    }

    /**
     * Returns the input element for the field.
     *
     * @since 1.0.0
     */
    public function render_control(Field $field, RenderContext $context): string
    {
        return '<input' . $context->attributes($field, ['type' => $this->input_type()] + $this->input_attributes($field)) . '>';
    }

    /**
     * Checks the value's shape and the required rule, then runs the type's check.
     *
     * @since 1.0.0
     */
    public function validate(Field $field, $raw): FieldResult
    {
        if (null === $raw) {
            $raw = '';
        }

        if (!is_string($raw) || strlen($raw) > self::MAX_LENGTH || false !== strpos($raw, "\0")) {
            return FieldResult::invalid(self::invalid_message());
        }

        if (!$this->allows_line_breaks() && false !== strpbrk($raw, "\r\n")) {
            return FieldResult::invalid(self::invalid_message());
        }

        if ('' === trim($raw)) {
            return $field->is_required() ? FieldResult::invalid(self::required_message()) : FieldResult::valid('');
        }

        return $this->check($field, $raw);
    }

    /**
     * Returns the value as plain text, joining multiple values with commas.
     *
     * @since 1.0.0
     */
    public function format(Field $field, $value): string
    {
        return is_array($value) ? implode(', ', $value) : (string) $value;
    }

    /**
     * Returns the HTML input type of the control.
     *
     * @since 1.0.0
     */
    protected function input_type(): string
    {
        return 'text';
    }

    /**
     * Type-specific attributes; see RenderContext::attributes() for the rules.
     *
     * @since 1.0.0
     */
    protected function input_attributes(Field $field): array
    {
        return ['placeholder' => $field->text('placeholder')];
    }

    /**
     * Reports whether the value may contain line breaks.
     *
     * @since 1.0.0
     */
    protected function allows_line_breaks(): bool
    {
        return false;
    }

    /**
     * Validates a non-empty, already shape-checked value.
     *
     * @since 1.0.0
     */
    protected function check(Field $field, string $value): FieldResult
    {
        return FieldResult::valid(sanitize_text_field($value));
    }

    /**
     * Returns the error shown when a required field is empty.
     *
     * @since 1.0.0
     */
    public static function required_message(): string
    {
        return __('This field is required.', 'elemacy');
    }

    /**
     * Returns the error shown for a malformed field value.
     *
     * @since 1.0.0
     */
    public static function invalid_message(): string
    {
        return __('Invalid field value.', 'elemacy');
    }
}
