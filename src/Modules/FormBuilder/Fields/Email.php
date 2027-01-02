<?php

namespace Elemacy\Modules\FormBuilder\Fields;

use Elemacy\Modules\FormBuilder\Definition\Field;
use Elemacy\Modules\FormBuilder\Submission\FieldResult;

defined('ABSPATH') || exit;

/**
 * A single email address field.
 *
 * @since 1.0.0
 */
final class Email extends AbstractFieldType
{
    /**
     * Returns the Email field type's saved key.
     *
     * @since 1.0.0
     */
    public function key(): string
    {
        return 'email';
    }

    /**
     * Returns the Email field type's label.
     *
     * @since 1.0.0
     */
    public function label(): string
    {
        return __('Email', 'elemacy');
    }

    /**
     * Returns the email input type.
     *
     * @since 1.0.0
     */
    protected function input_type(): string
    {
        return 'email';
    }

    /**
     * Accepts the value only when it is a valid email address.
     *
     * @since 1.0.0
     */
    protected function check(Field $field, string $value): FieldResult
    {
        $value = trim($value);

        return is_email($value)
            ? FieldResult::valid(sanitize_email($value))
            : FieldResult::invalid(__('Please enter a valid email address.', 'elemacy'));
    }
}
