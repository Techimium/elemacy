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
 * Dynamic tag that outputs an ACF color picker field.
 *
 * @since 1.0.0
 */
class AcfColor extends Tag
{
    use LoopLevelControl;

    /**
     * Returns the ACF Color Picker tag's name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-acf-color';
    }

    /**
     * Returns the ACF Color Picker tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return __('ACF Color Picker Field', 'elemacy');
    }

    /**
     * Returns the panel group of the ACF Color Picker tag.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the value categories of the ACF Color Picker tag.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::COLOR_CATEGORY];
    }

    /**
     * Returns the setting shown in the ACF Color Picker tag's panel preview.
     *
     * @since 1.0.0
     */
    public function get_panel_template_setting_key()
    {
        return 'key';
    }

    /**
     * Prints the color value of the chosen ACF field.
     *
     * @since 1.0.0
     */
    public function render()
    {
        $key = $this->get_settings('key');

        if (empty($key)) {
            return;
        }

        $value = $this->read_at_loop_level(fn() => (new AcfFieldReader())->get_field_value((string) $key));

        if (is_string($value) || is_numeric($value)) {
            echo wp_kses_post($value);
        }
    }

    /**
     * Registers the ACF Color Picker tag's field name and loop level controls.
     *
     * @since 1.0.0
     */
    protected function register_controls()
    {
        $this->add_control(
            'key',
            [
                'label' => esc_html__('Field Name (Meta Key)', 'elemacy'),
                'type' => Controls_Manager::TEXT,
                'placeholder' => esc_html__('Enter ACF field key/name (e.g. my_custom_field)', 'elemacy'),
                'ai' => [
                    'active' => false,
                ],
            ]
        );

        $this->register_loop_level_control();
    }

    /**
     * Returns the ACF field types listed for the ACF Color Picker tag.
     *
     * @since 1.0.0
     */
    public function get_supported_fields()
    {
        return [
            'color_picker',
        ];
    }
}
