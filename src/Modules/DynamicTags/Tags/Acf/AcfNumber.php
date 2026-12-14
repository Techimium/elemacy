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
 * Dynamic tag that outputs an ACF number field.
 *
 * @since 1.0.0
 */
class AcfNumber extends Tag
{
    use LoopLevelControl;

    /**
     * Returns the ACF Number tag's name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-acf-number';
    }

    /**
     * Returns the ACF Number tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return __('ACF Number Field', 'elemacy');
    }

    /**
     * Returns the panel group of the ACF Number tag.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the value categories of the ACF Number tag.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [
            Module::NUMBER_CATEGORY,
            Module::POST_META_CATEGORY,
            Module::TEXT_CATEGORY,
        ];
    }

    /**
     * Prints the value of the chosen ACF number field.
     *
     * @since 1.0.0
     */
    public function render()
    {
        $value = $this->read_at_loop_level(fn() => (new AcfFieldReader())->get_field_value((string) $this->get_settings('key')));

        echo wp_kses_post($value);
    }

    /**
     * Returns the setting shown in the ACF Number tag's panel preview.
     *
     * @since 1.0.0
     */
    public function get_panel_template_setting_key()
    {
        return 'key';
    }

    /**
     * Registers the ACF Number tag's field name and loop level controls.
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
     * Returns the ACF field types listed for the ACF Number tag.
     *
     * @since 1.0.0
     */
    public function get_supported_fields()
    {
        return [
            'number',
        ];
    }
}
