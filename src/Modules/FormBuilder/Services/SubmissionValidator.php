<?php

namespace Elemacy\Modules\FormBuilder\Services;

use Elemacy\Modules\FormBuilder\Contracts\FieldTypeInterface;
use Elemacy\Modules\FormBuilder\Definition\FormDefinition;
use Elemacy\Http\Exceptions\ValidationException;

defined('ABSPATH') || exit;

/**
 * Checks submitted values against the saved fields: unknown field IDs are
 * rejected, each field's own type validates its value, and a field whose
 * type is no longer registered is skipped. Validating comes before
 * sanitizing, so a malformed shape or injected header cannot disappear.
 *
 * @since 1.0.0
 */
final class SubmissionValidator
{
    /**
     * Most values one submission may contain.
     *
     * @since 1.0.0
     */
    public const MAX_FIELDS = 200;
    /**
     * Largest JSON size of the submitted values, in bytes.
     *
     * @since 1.0.0
     */
    public const MAX_BYTES  = 65536;

    /**
     * Holds the registry of form field types.
     *
     * @since 1.0.0
     *
     * @var FieldTypeRegistry
     */
    private FieldTypeRegistry $types;

    /**
     * Sets up the validator with the field type registry.
     *
     * @since 1.0.0
     */
    public function __construct(FieldTypeRegistry $types)
    {
        $this->types = $types;
    }

    /**
     * Returns the sanitized values, or throws with the errors of each invalid field.
     *
     * @since 1.0.0
     *
     * @param FormDefinition $form   The saved form.
     * @param mixed          $values The submitted form_fields, keyed by field ID.
     * @return array<string, string|string[]> Sanitized values by field ID, in field order.
     * @throws ValidationException With errors keyed by field ID.
     */
    public function validate(FormDefinition $form, $values): array
    {
        if (null === $values) {
            $values = [];
        }

        if (!is_array($values) || count($values) > self::MAX_FIELDS || strlen((string) wp_json_encode($values)) > self::MAX_BYTES) {
            throw self::failure(['form' => __('Invalid form fields.', 'elemacy')]); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Plain-text JSON; the form runtime inserts it with textContent.
        }

        $errors = [];
        $clean = [];

        foreach (array_keys($values) as $id) {
            $field = $form->field((string) $id);
            $type = $field ? $this->types->get($field->type()) : null;

            if (!$type || FieldTypeInterface::LAYOUT_CONTENT === $type->layout()) {
                $errors[(string) $id] = __('Unknown field.', 'elemacy');
            }
        }

        foreach ($form->fields() as $id => $field) {
            $type = $this->types->get($field->type());

            if (!$type) {
                continue;
            }

            $result = $type->validate($field, $values[$id] ?? null);

            if (!$result->is_valid()) {
                $errors[$id] = $result->message();
            } elseif ($result->has_value()) {
                $clean[$id] = $result->value();
            }
        }

        if ($errors) {
            throw self::failure($errors); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Plain-text JSON; the form runtime inserts it with textContent.
        }

        return $clean;
    }

    /**
     * Creates the validation exception that carries the field error messages.
     *
     * @since 1.0.0
     *
     * @param array<string, string> $errors Plain-text messages by field ID, or 'form'.
     */
    public static function failure(array $errors): ValidationException
    {
        return ValidationException::with_errors($errors, __('Please correct the highlighted fields.', 'elemacy'));
    }
}
