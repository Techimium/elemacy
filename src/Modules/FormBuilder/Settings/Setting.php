<?php

namespace Elemacy\Modules\FormBuilder\Settings;

defined('ABSPATH') || exit;

/**
 * One authored setting of a field type or submit action, described without
 * any builder's control API. Each builder turns it into its own editor
 * control (the Elementor Form widget does so in ElementorSettingControls),
 * so an extension written once works in every builder.
 *
 * @since 1.0.0
 */
final class Setting
{
    /**
     * Kind of a single line text setting.
     *
     * @since 1.0.0
     */
    public const TEXT     = 'text';
    /**
     * Kind of a multi-line text setting.
     *
     * @since 1.0.0
     */
    public const TEXTAREA = 'textarea';
    /**
     * Kind of a numeric setting.
     *
     * @since 1.0.0
     */
    public const NUMBER   = 'number';
    /**
     * Kind of an on or off setting.
     *
     * @since 1.0.0
     */
    public const SWITCHER = 'switcher';
    /**
     * Kind of a setting that picks one option from a list.
     *
     * @since 1.0.0
     */
    public const SELECT   = 'select';

    /**
     * Every setting kind the engine supports.
     *
     * @since 1.0.0
     */
    public const KINDS = [self::TEXT, self::TEXTAREA, self::NUMBER, self::SWITCHER, self::SELECT];

    /**
     * Field settings Free defines once, with a fixed kind, so every field type
     * that offers one shares the same saved key. A type opts in by listing
     * Setting::standard($key) in its settings().
     *
     * @since 1.0.0
     */
    public const STANDARD = [
        'placeholder' => self::TEXT,
        'required'    => self::SWITCHER,
        'options'     => self::TEXTAREA,
        'field_value' => self::TEXT,
    ];

    /**
     * The saved value of an enabled switcher.
     *
     * @since 1.0.0
     */
    public const ON = 'yes';

    /**
     * Stores the saved setting key.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $key;
    /**
     * Stores the setting kind.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $kind;
    /**
     * Stores the editor label.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $label;

    /**
     * Stores the default value.
     *
     * @since 1.0.0
     *
     * @var mixed
     */
    private $default = '';
    /**
     * Stores the help text shown with the setting.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $description = '';
    /**
     * Stores the placeholder text of the editor control.
     *
     * @since 1.0.0
     *
     * @var string
     */
    private string $placeholder = '';

    /**
     * Stores the choices of a select setting, as value to label.
     *
     * @since 1.0.0
     *
     * @var array<string, string>
     */
    private array $options = [];

    /**
     * Sets up a setting from its key, kind and label.
     *
     * @since 1.0.0
     */
    private function __construct(string $key, string $kind, string $label)
    {
        $this->key = $key;
        $this->kind = $kind;
        $this->label = $label;
    }

    /**
     * Creates a single line text setting.
     *
     * @since 1.0.0
     */
    public static function text(string $key, string $label): self
    {
        return new self($key, self::TEXT, $label);
    }

    /**
     * Creates a multi-line text setting.
     *
     * @since 1.0.0
     */
    public static function textarea(string $key, string $label): self
    {
        return new self($key, self::TEXTAREA, $label);
    }

    /**
     * Creates a numeric setting.
     *
     * @since 1.0.0
     */
    public static function number(string $key, string $label): self
    {
        return new self($key, self::NUMBER, $label);
    }

    /**
     * Creates an on or off setting.
     *
     * @since 1.0.0
     */
    public static function switcher(string $key, string $label): self
    {
        return new self($key, self::SWITCHER, $label);
    }

    /**
     * Creates a setting that picks one of the given options.
     *
     * @since 1.0.0
     *
     * @param string                $key     The saved setting key.
     * @param string                $label   The editor label.
     * @param array<string, string> $options Saved value => label.
     */
    public static function select(string $key, string $label, array $options): self
    {
        $setting = new self($key, self::SELECT, $label);
        $setting->options = $options;

        return $setting;
    }

    /**
     * A standard field setting (see STANDARD) with Free's own label.
     *
     * @since 1.0.0
     *
     * @throws \InvalidArgumentException For a key that is not standard.
     */
    public static function standard(string $key): self
    {
        switch ($key) {
            case 'placeholder':
                return self::text($key, __('Placeholder', 'elemacy'));
            case 'required':
                return self::switcher($key, __('Required', 'elemacy'));
            case 'options':
                return self::textarea($key, __('Options', 'elemacy'))
                    ->with_description(__('Enter each option on its own line. To use a value other than the label, separate them with a pipe, for example: First Name|f_name', 'elemacy'));
            case 'field_value':
                return self::text($key, __('Value', 'elemacy'));
        }

        throw new \InvalidArgumentException(sprintf('"%s" is not a standard form field setting.', esc_html($key)));
    }

    /**
     * Returns a copy of the setting with the given default value.
     *
     * @since 1.0.0
     *
     * @param mixed $value
     */
    public function with_default($value): self
    {
        $setting = clone $this;
        $setting->default = $value;

        return $setting;
    }

    /**
     * Returns a copy of the setting with the given help text.
     *
     * @since 1.0.0
     */
    public function with_description(string $description): self
    {
        $setting = clone $this;
        $setting->description = $description;

        return $setting;
    }

    /**
     * Returns a copy of the setting with the given placeholder.
     *
     * @since 1.0.0
     */
    public function with_placeholder(string $placeholder): self
    {
        $setting = clone $this;
        $setting->placeholder = $placeholder;

        return $setting;
    }

    /**
     * Returns the saved setting key.
     *
     * @since 1.0.0
     */
    public function key(): string
    {
        return $this->key;
    }

    /**
     * Returns the setting's kind.
     *
     * @since 1.0.0
     */
    public function kind(): string
    {
        return $this->kind;
    }

    /**
     * Returns the editor label.
     *
     * @since 1.0.0
     */
    public function label(): string
    {
        return $this->label;
    }

    /**
     * Returns the default value.
     *
     * @since 1.0.0
     *
     * @return mixed
     */
    public function default()
    {
        return $this->default;
    }

    /**
     * Returns the help text.
     *
     * @since 1.0.0
     */
    public function description(): string
    {
        return $this->description;
    }

    /**
     * Returns the placeholder text.
     *
     * @since 1.0.0
     */
    public function placeholder(): string
    {
        return $this->placeholder;
    }

    /**
     * Returns the choices of a select setting.
     *
     * @since 1.0.0
     *
     * @return array<string, string>
     */
    public function options(): array
    {
        return $this->options;
    }
}
