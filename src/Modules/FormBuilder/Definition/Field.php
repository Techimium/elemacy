<?php

namespace Elemacy\Modules\FormBuilder\Definition;

use Elemacy\Modules\FormBuilder\Settings\Setting;

defined('ABSPATH') || exit;

/**
 * One authored field of a saved form, addressed by its stable field ID.
 *
 * @since 1.0.0
 */
final class Field
{
    /**
     * Stores the stable field ID.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $id;
    /**
     * Stores the field type key.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $type;
    /**
     * Stores the authored label.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $label;
    /**
     * Stores every saved setting of the field.
     *
     * @since 1.0.0
     *
     * @var array
     */
    private array $settings;

    /**
     * Sets up a field from its ID, type, label and saved settings.
     *
     * @since 1.0.0
     *
     * @param string $id       The stable field ID.
     * @param string $type     The field type key.
     * @param string $label    The authored label.
     * @param array  $settings Every saved setting of the field (its repeater row).
     */
    public function __construct(string $id, string $type, string $label, array $settings)
    {
        $this->id = $id;
        $this->type = $type;
        $this->label = $label;
        $this->settings = $settings;
    }

    /**
     * Returns the field's stable ID.
     *
     * @since 1.0.0
     */
    public function id(): string
    {
        return $this->id;
    }

    /**
     * Returns the field's type key.
     *
     * @since 1.0.0
     */
    public function type(): string
    {
        return $this->type;
    }

    /**
     * Returns the field's authored label.
     *
     * @since 1.0.0
     */
    public function label(): string
    {
        return $this->label;
    }

    /**
     * Returns one saved setting, or the given default when it is absent.
     *
     * @since 1.0.0
     *
     * @param string $key           A saved setting key.
     * @param mixed  $default_value Returned when the setting is absent.
     * @return mixed
     */
    public function setting(string $key, $default_value = null)
    {
        return array_key_exists($key, $this->settings) ? $this->settings[$key] : $default_value;
    }

    /**
     * A setting as a trimmed string, '' when absent or not scalar.
     *
     * @since 1.0.0
     */
    public function text(string $key): string
    {
        $value = $this->setting($key, '');

        return is_scalar($value) ? trim((string) $value) : '';
    }

    /**
     * Checks whether the field is marked as required.
     *
     * @since 1.0.0
     */
    public function is_required(): bool
    {
        $value = $this->setting('required', '');

        return Setting::ON === $value || true === $value;
    }

    /**
     * Returns all saved settings of the field.
     *
     * @since 1.0.0
     */
    public function settings(): array
    {
        return $this->settings;
    }
}
