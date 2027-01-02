<?php

namespace Elemacy\Modules\FormBuilder\Contracts;

use Elemacy\Modules\FormBuilder\Definition\Field;
use Elemacy\Modules\FormBuilder\Rendering\RenderContext;
use Elemacy\Modules\FormBuilder\Settings\Setting;
use Elemacy\Modules\FormBuilder\Submission\FieldResult;

defined('ABSPATH') || exit;

/**
 * A kind of form field: its settings, its control markup, and the server-side
 * rule for its value. Register one on Hooks::FORM_FIELD_TYPES_REGISTER_ACTION.
 * Extend Fields\AbstractFieldType rather than implementing this directly:
 * new methods arrive there with defaults, never here.
 *
 * @since 1.0.0
 */
interface FieldTypeInterface
{
    /**
     * A labelled single control.
     *
     * @since 1.0.0
     */
    public const LAYOUT_FIELD = 'field';

    /**
     * Several controls under one legend (radio, checkbox, acceptance).
     *
     * @since 1.0.0
     */
    public const LAYOUT_GROUP = 'group';

    /**
     * A control with no visible chrome (hidden).
     *
     * @since 1.0.0
     */
    public const LAYOUT_HIDDEN = 'hidden';

    /**
     * Content that submits nothing (HTML).
     *
     * @since 1.0.0
     */
    public const LAYOUT_CONTENT = 'content';

    /**
     * The saved type identifier, e.g. 'number'. Never change it once released.
     *
     * @since 1.0.0
     */
    public function key(): string;

    /**
     * Returns the field type's name as shown in the editor.
     *
     * @since 1.0.0
     */
    public function label(): string;

    /**
     * Returns the settings that fields of this type offer in the editor.
     *
     * @since 1.0.0
     *
     * @return Setting[] Shown in the field's settings while this type is selected.
     */
    public function settings(): array;

    /**
     * One of the LAYOUT_* constants.
     *
     * @since 1.0.0
     */
    public function layout(): string;

    /**
     * The control markup only; the engine renders the wrapper, label and error slot.
     *
     * @since 1.0.0
     */
    public function render_control(Field $field, RenderContext $context): string;

    /**
     * Check and sanitize the submitted value, which is null when the browser
     * sent nothing. Never trust its shape.
     *
     * @since 1.0.0
     *
     * @param Field $field The saved field.
     * @param mixed $raw   The submitted value.
     */
    public function validate(Field $field, $raw): FieldResult;

    /**
     * The value as plain text for emails and other plain-text uses.
     *
     * @since 1.0.0
     *
     * @param Field           $field The saved field.
     * @param string|string[] $value A value validate() accepted.
     */
    public function format(Field $field, $value): string;
}
