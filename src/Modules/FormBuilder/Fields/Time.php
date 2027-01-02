<?php

namespace Elemacy\Modules\FormBuilder\Fields;

use Elemacy\Modules\FormBuilder\Definition\Field;
use Elemacy\Modules\FormBuilder\Settings\Setting;
use Elemacy\Modules\FormBuilder\Submission\FieldResult;

defined('ABSPATH') || exit;

/**
 * A time of day as 24-hour HH:MM, which is what the browser's time input posts.
 *
 * @since 1.0.0
 */
final class Time extends AbstractFieldType
{
    /**
     * Returns the Time field type's saved key.
     *
     * @since 1.0.0
     */
    public function key(): string
    {
        return 'time';
    }

    /**
     * Returns the Time field type's label.
     *
     * @since 1.0.0
     */
    public function label(): string
    {
        return __('Time', 'elemacy');
    }

    /**
     * Returns the Time field's required setting.
     *
     * @since 1.0.0
     */
    public function settings(): array
    {
        return [Setting::standard('required')];
    }

    /**
     * Returns the time input type.
     *
     * @since 1.0.0
     */
    protected function input_type(): string
    {
        return 'time';
    }

    /**
     * Returns no extra attributes for the time input.
     *
     * @since 1.0.0
     */
    protected function input_attributes(Field $field): array
    {
        return [];
    }

    /**
     * Checks that the value is a 24-hour time as HH:MM.
     *
     * @since 1.0.0
     */
    protected function check(Field $field, string $value): FieldResult
    {
        return 1 === preg_match('/\A([01][0-9]|2[0-3]):[0-5][0-9]\z/', $value)
            ? FieldResult::valid($value)
            : FieldResult::invalid(__('Enter a valid time.', 'elemacy'));
    }
}
