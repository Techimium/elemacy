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
 * Dynamic tag that outputs an ACF date time field.
 *
 * @since 1.0.0
 */
class AcfDateTime extends Tag
{
    use LoopLevelControl;

    /**
     * Returns the ACF Date Time tag's name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-acf-date-time';
    }

    /**
     * Returns the ACF Date Time tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return __('ACF Date Time Field', 'elemacy');
    }

    /**
     * Returns the panel group of the ACF Date Time tag.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the value categories of the ACF Date Time tag.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [
            Module::DATETIME_CATEGORY,
            Module::TEXT_CATEGORY,
        ];
    }

    /**
     * Prints the value of the chosen ACF date time field.
     *
     * @since 1.0.0
     */
    public function render()
    {
        $value = $this->read_at_loop_level(fn() => (new AcfFieldReader())->get_field_value((string) $this->get_settings('key')));

        echo wp_kses_post($value);
    }

    /**
     * Returns the setting shown in the ACF Date Time tag's panel preview.
     *
     * @since 1.0.0
     */
    public function get_panel_template_setting_key()
    {
        return 'key';
    }

    /**
     * Registers the ACF Date Time tag's field name and loop level controls.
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
     * Returns the ACF field types listed for the ACF Date Time tag.
     *
     * @since 1.0.0
     */
    public function get_supported_fields()
    {
        return [
            'date_time_picker',
        ];
    }
}
