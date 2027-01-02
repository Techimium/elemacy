<?php

namespace Elemacy\Modules\FormBuilder\Definition;

defined('ABSPATH') || exit;

/**
 * A saved form as the engine sees it, whichever builder authored it: where it
 * lives, its fields in authored order, the submit actions it selected and
 * every saved setting (actions read their own from settings()).
 *
 * @since 1.0.0
 */
final class FormDefinition
{
    /**
     * Stores the key of the form source that authored the form.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $source;
    /**
     * Stores the ID of the post that holds the form.
     *
     * @since 1.0.0
     *
     * @var int
     */
    private int $owner;
    /**
     * Stores the form's ID within its owner.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $id;

    /**
     * Stores the fields keyed by field ID, in authored order.
     *
     * @since 1.0.0
     *
     * @var array<string, Field>
     */
    private array $fields = [];

    /**
     * Stores the selected submit action keys, in authored order.
     *
     * @since 1.0.0
     *
     * @var string[]
     */
    private array $actions;
    /**
     * Stores every saved form setting.
     *
     * @since 1.0.0
     *
     * @var array
     */
    private array $settings;

    /**
     * Sets up a form, indexing fields by ID and removing repeated actions.
     *
     * @since 1.0.0
     *
     * @param string   $source   The builder's form source key.
     * @param int      $owner    The post storing the form.
     * @param string   $id       The form's ID within its owner.
     * @param Field[]  $fields   In authored order; IDs must be unique.
     * @param string[] $actions  Selected submit action keys, in authored order.
     * @param array    $settings Every saved form setting.
     */
    public function __construct(string $source, int $owner, string $id, array $fields, array $actions, array $settings)
    {
        $this->source = $source;
        $this->owner = $owner;
        $this->id = $id;

        foreach ($fields as $field) {
            $this->fields[$field->id()] = $field;
        }

        $this->actions = array_values(array_unique($actions));
        $this->settings = $settings;
    }

    /**
     * Returns the key of the form source that authored the form.
     *
     * @since 1.0.0
     */
    public function source(): string
    {
        return $this->source;
    }

    /**
     * The post that stores the form: a page, a post or a library template.
     *
     * @since 1.0.0
     */
    public function owner(): int
    {
        return $this->owner;
    }

    /**
     * Returns the form's ID within its owner.
     *
     * @since 1.0.0
     */
    public function id(): string
    {
        return $this->id;
    }

    /**
     * Returns the form's fields.
     *
     * @since 1.0.0
     *
     * @return array<string, Field> Keyed by field ID, in authored order.
     */
    public function fields(): array
    {
        return $this->fields;
    }

    /**
     * Returns the field with the given ID, or null when there is none.
     *
     * @since 1.0.0
     */
    public function field(string $id): ?Field
    {
        return $this->fields[$id] ?? null;
    }

    /**
     * Returns the keys of the selected submit actions.
     *
     * @since 1.0.0
     *
     * @return string[]
     */
    public function actions(): array
    {
        return $this->actions;
    }

    /**
     * Returns one saved form setting, or the given default when it is absent.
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
     * Returns every saved form setting.
     *
     * @since 1.0.0
     */
    public function settings(): array
    {
        return $this->settings;
    }
}
