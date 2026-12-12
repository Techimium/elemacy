<?php

namespace Elemacy\Modules\FormBuilder\Services;

use Elemacy\Modules\FormBuilder\Contracts\FieldTypeInterface;
use Elemacy\Modules\FormBuilder\Submission\Submission;

defined('ABSPATH') || exit;

/**
 * Fills an authored HTML email body: [all-fields] lists every field that
 * submits a value, as "Label: value", and [field id="..."] inserts one field's
 * value. Values are formatted by their field type and HTML-escaped; the
 * authored body around them is trusted as written.
 *
 * @since 1.0.0
 */
final class EmailTemplate
{
    /**
     * Placeholder replaced by a list of every submitted field.
     *
     * @since 1.0.0
     */
    public const ALL_FIELDS = '[all-fields]';

    /**
     * Holds the field types used to format submitted values.
     *
     * @since 1.0.0
     *
     * @var FieldTypeRegistry
     */
    private FieldTypeRegistry $types;

    /**
     * Sets up the template renderer with the field type registry.
     *
     * @since 1.0.0
     */
    public function __construct(FieldTypeRegistry $types)
    {
        $this->types = $types;
    }

    /**
     * Returns the email body with its field placeholders replaced by submitted values.
     *
     * @since 1.0.0
     */
    public function render(string $body, Submission $submission): string
    {
        // One pass, so a submitted value that looks like a placeholder stays text.
        return (string) preg_replace_callback('/\[all-fields\]|\[field\s+id=(["\'])([A-Za-z0-9_-]{1,64})\1\s*\]/', function (array $found) use ($submission): string {
            return self::ALL_FIELDS === $found[0] ? $this->all_fields($submission) : nl2br(esc_html($this->text($submission, $found[2])));
        }, $body);
    }

    /**
     * One field's value as plain text, '' when the field submitted none.
     *
     * @since 1.0.0
     */
    public function text(Submission $submission, string $field_id): string
    {
        $field = $submission->field($field_id);
        $type = $field ? $this->types->get($field->type()) : null;

        if (!$type || !array_key_exists($field_id, $submission->values())) {
            return '';
        }

        return $type->format($field, $submission->value($field_id));
    }

    /**
     * Returns every submitted field as escaped "Label: value" HTML lines.
     *
     * @since 1.0.0
     */
    private function all_fields(Submission $submission): string
    {
        $lines = [];

        foreach ($submission->form()->fields() as $id => $field) {
            $type = $this->types->get($field->type());

            if (!$type || FieldTypeInterface::LAYOUT_CONTENT === $type->layout() || !array_key_exists($id, $submission->values())) {
                continue;
            }

            $label = '' !== $field->label() ? $field->label() : $id;
            $lines[] = '<strong>' . esc_html($label) . ':</strong> ' . nl2br(esc_html($this->text($submission, $id)));
        }

        return implode('<br>', $lines);
    }
}
