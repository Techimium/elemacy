<?php

namespace Elemacy\Modules\DynamicTags\Tags\Acf;

use Elementor\Controls_Manager;
use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module;
use Elemacy\Integrations\Acf\AcfFieldReader;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

/**
 * Dynamic tag that outputs the value of an ACF field as text.
 *
 * @since 1.0.0
 */
class AcfField extends Tag
{
    use LoopLevelControl;

    /**
     * Returns the ACF Field tag's name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-acf-field';
    }

    /**
     * Returns the ACF Field tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('ACF Field', 'elemacy');
    }

    /**
     * Returns the panel group of the ACF Field tag.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the value categories of the ACF Field tag.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [
            Module::TEXT_CATEGORY,
            Module::POST_META_CATEGORY,
        ];
    }

    /**
     * Registers the ACF Field tag's field name and loop level controls.
     *
     * @since 1.0.0
     */
    protected function register_controls()
    {
        $this->add_control(
            'field',
            [
                'label'   => esc_html__('Field', 'elemacy'),
                'type'    => Controls_Manager::SELECT,
                'default' => '',
                'groups'  => $this->field_choices(),
            ]
        );

        $this->add_control(
            'key',
            [
                'label' => esc_html__('Field Name (Meta Key)', 'elemacy'),
                'condition' => [
                    'field' => '',
                ],
                'type' => Controls_Manager::TEXT,
                'placeholder' => esc_html__('Enter ACF field key/name (e.g. my_custom_field)', 'elemacy'),
                'description' => esc_html__('Supported ACF fields: text, textarea, number, email, password, WYSIWYG, select, checkbox, radio, true/false, oEmbed, Google Map, date picker, time picker, date/time picker, color picker.', 'elemacy'),
                'ai' => [
                    'active' => false,
                ],
            ]
        );

        $this->register_loop_level_control();
    }

    /**
     * Returns the setting shown in the ACF Field tag's panel preview.
     *
     * @since 1.0.0
     */
    public function get_panel_template_setting_key()
    {
        return 'key';
    }

    /**
     * Prints the chosen ACF field value when it is a string or number.
     *
     * @since 1.0.0
     */
    public function render()
    {
        // A field picked from the list wins; a typed name serves fields
        // registered in code, and every tag saved before the list existed.
        $picked = (string) $this->get_settings('field');
        $key = '' !== $picked ? $picked : $this->get_settings('key');

        if (empty($key)) {
            return;
        }

        $value = $this->read_at_loop_level(fn() => (new AcfFieldReader())->get_field_value((string) $key));

        if (is_string($value) || is_numeric($value)) {
            echo wp_kses_post($value);
        }
    }

    /**
     * Returns the field choices: a typed name first, then the text-like
     * fields of each registered field group, by label, under its title.
     *
     * @since 1.0.0
     *
     * @return array<string, string|array{label: string, options: array<string, string>}>
     */
    private function field_choices(): array
    {
        $choices = ['' => esc_html__('Type a field name', 'elemacy')];

        if (!function_exists('acf_get_field_groups') || !function_exists('acf_get_fields')) {
            return $choices;
        }

        $types = ['text', 'textarea', 'number', 'range', 'email', 'url', 'password', 'wysiwyg', 'select', 'checkbox', 'radio', 'button_group', 'true_false', 'oembed', 'google_map', 'date_picker', 'time_picker', 'date_time_picker', 'color_picker'];

        foreach (acf_get_field_groups() as $group) {
            $options = [];

            foreach ((array) acf_get_fields($group) as $field) {
                if (!empty($field['name']) && in_array($field['type'] ?? '', $types, true)) {
                    $options[(string) $field['name']] = '' !== (string) ($field['label'] ?? '') ? (string) $field['label'] : (string) $field['name'];
                }
            }

            if ($options) {
                // A string index keeps the groups in order once sent to the editor.
                $choices['group:' . ($group['key'] ?? count($choices))] = [
                    'label'   => (string) ($group['title'] ?? ''),
                    'options' => $options,
                ];
            }
        }

        return $choices;
    }
}
