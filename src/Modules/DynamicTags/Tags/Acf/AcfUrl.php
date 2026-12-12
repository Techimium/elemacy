<?php
namespace Elemacy\Modules\DynamicTags\Tags\Acf;

use Elementor\Controls_Manager;
use Elementor\Core\DynamicTags\Data_Tag;
use Elementor\Modules\DynamicTags\Module;
use Elemacy\Integrations\Acf\AcfFieldReader;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

/**
 * Dynamic tag that supplies a URL from an ACF field.
 *
 * @since 1.0.0
 */
class AcfUrl extends Data_Tag
{
    use LoopLevelControl;

    /**
     * Returns the ACF URL tag's name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-acf-url';
    }

    /**
     * Returns the ACF URL tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return __('ACF URL Field', 'elemacy');
    }

    /**
     * Returns the panel group of the ACF URL tag.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the value categories of the ACF URL tag.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::URL_CATEGORY];
    }

    /**
     * Returns the setting shown in the ACF URL tag's panel preview.
     *
     * @since 1.0.0
     */
    public function get_panel_template_setting_key()
    {
        return 'key';
    }

    /**
     * Returns the chosen ACF field value, or the fallback when it is empty.
     *
     * @since 1.0.0
     */
    public function get_value(array $options = [])
    {
        $value = $this->read_at_loop_level(fn() => (new AcfFieldReader())->get_field_value((string) $this->get_settings('key')));

        if (empty($value) && $this->get_settings('fallback')) {
            $value = $this->get_settings('fallback');
        }

        return wp_kses_post($value);
    }

    /**
     * Registers the ACF URL tag's field name, fallback and loop level controls.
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

        $this->add_control(
            'fallback',
            [
                'label' => esc_html__('Fallback', 'elemacy'),
            ]
        );

        $this->register_loop_level_control();
    }

    /**
     * Returns the ACF field types listed for the ACF URL tag.
     *
     * @since 1.0.0
     */
    public function get_supported_fields()
    {
        return [
            'text',
            'email',
            'image',
            'file',
            'page_link',
            'post_object',
            'relationship',
            'taxonomy',
            'url',
        ];
    }
}
