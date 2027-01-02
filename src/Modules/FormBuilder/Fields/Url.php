<?php

namespace Elemacy\Modules\FormBuilder\Fields;

use Elemacy\Modules\FormBuilder\Definition\Field;
use Elemacy\Modules\FormBuilder\Submission\FieldResult;

defined('ABSPATH') || exit;

/**
 * A web address; only http and https are accepted.
 *
 * @since 1.0.0
 */
final class Url extends AbstractFieldType
{
    /**
     * Returns the URL field type's saved key.
     *
     * @since 1.0.0
     */
    public function key(): string
    {
        return 'url';
    }

    /**
     * Returns the URL field type's label.
     *
     * @since 1.0.0
     */
    public function label(): string
    {
        return __('URL', 'elemacy');
    }

    /**
     * Returns the url input type.
     *
     * @since 1.0.0
     */
    protected function input_type(): string
    {
        return 'url';
    }

    /**
     * Accepts the value only when it is a valid http or https URL.
     *
     * @since 1.0.0
     */
    protected function check(Field $field, string $value): FieldResult
    {
        $value = trim($value);
        $scheme = strtolower((string) wp_parse_url($value, PHP_URL_SCHEME));

        if (false === filter_var($value, FILTER_VALIDATE_URL) || !in_array($scheme, ['http', 'https'], true)) {
            return FieldResult::invalid(__('Enter a valid URL starting with http:// or https://.', 'elemacy'));
        }

        return FieldResult::valid(esc_url_raw($value, ['http', 'https']));
    }
}
