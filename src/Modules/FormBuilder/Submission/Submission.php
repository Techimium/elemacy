<?php

namespace Elemacy\Modules\FormBuilder\Submission;

use Elemacy\Modules\FormBuilder\Definition\Field;
use Elemacy\Modules\FormBuilder\Definition\FormDefinition;

defined('ABSPATH') || exit;

/**
 * A validated submission: the saved form, its values by field ID, and request facts.
 *
 * @since 1.0.0
 */
final class Submission
{
    /**
     * Stores the saved form that was submitted.
     *
     * @since 1.0.0
     *
     * @var FormDefinition
     */
    private FormDefinition $form;

    /**
     * Stores the sanitized values by field ID.
     *
     * @since 1.0.0
     *
     * @var array<string, string|string[]>
     */
    private array $values;
    /**
     * Stores facts about the request.
     *
     * @since 1.0.0
     *
     * @var SubmissionMeta
     */
    private SubmissionMeta $meta;

    /**
     * Sets up a submission from the form, its values and the request facts.
     *
     * @since 1.0.0
     *
     * @param FormDefinition                 $form   The saved form.
     * @param array<string, string|string[]> $values Sanitized, by field ID, in field order.
     * @param SubmissionMeta                 $meta   Request facts.
     */
    public function __construct(FormDefinition $form, array $values, SubmissionMeta $meta)
    {
        $this->form = $form;
        $this->values = $values;
        $this->meta = $meta;
    }

    /**
     * Returns the saved form that was submitted.
     *
     * @since 1.0.0
     */
    public function form(): FormDefinition
    {
        return $this->form;
    }

    /**
     * Returns all submitted values by field ID.
     *
     * @since 1.0.0
     *
     * @return array<string, string|string[]>
     */
    public function values(): array
    {
        return $this->values;
    }

    /**
     * Returns one field's submitted value, or the given default.
     *
     * @since 1.0.0
     *
     * @param string $field_id      A field ID.
     * @param mixed  $default_value Returned when the field submitted no value.
     * @return mixed
     */
    public function value(string $field_id, $default_value = null)
    {
        return array_key_exists($field_id, $this->values) ? $this->values[$field_id] : $default_value;
    }

    /**
     * Returns the form's field with the given ID, or null.
     *
     * @since 1.0.0
     */
    public function field(string $field_id): ?Field
    {
        return $this->form->field($field_id);
    }

    /**
     * Returns the facts about the request.
     *
     * @since 1.0.0
     */
    public function meta(): SubmissionMeta
    {
        return $this->meta;
    }
}
