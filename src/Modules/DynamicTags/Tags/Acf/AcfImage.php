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
 * Dynamic tag that supplies the image of an ACF image field.
 *
 * @since 1.0.0
 */
class AcfImage extends Data_Tag
{
    use LoopLevelControl;

    /**
     * Returns the ACF Image tag's name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-acf-image';
    }

    /**
     * Returns the ACF Image tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('ACF Image Field', 'elemacy');
    }

    /**
     * Returns the panel group of the ACF Image tag.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the value categories of the ACF Image tag.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::IMAGE_CATEGORY];
    }

    /**
     * Returns the setting shown in the ACF Image tag's panel preview.
     *
     * @since 1.0.0
     */
    public function get_panel_template_setting_key()
    {
        return 'key';
    }

    /**
     * Returns the ID and URL of the ACF image, or of the fallback image.
     *
     * @since 1.0.0
     */
    public function get_value(array $options = [])
    {
        $image_data = [
            'id' => null,
            'url' => '',
        ];

        $value = $this->read_at_loop_level(fn() => (new AcfFieldReader())->get_field_value((string) $this->get_settings('key')));

        if (empty($value) && $this->get_settings('fallback')) {
            $value = $this->get_settings('fallback');
        }

        if (!empty($value) && is_array($value)) {
            $image_data['id'] = $value['id'];
            $image_data['url'] = $value['url'];
        }

        return $image_data;
    }

    /**
     * Registers the ACF Image tag's field name, fallback and loop level controls.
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
                'type' => Controls_Manager::MEDIA,
            ]
        );

        $this->register_loop_level_control();
    }

    /**
     * Returns the ACF field types listed for the ACF Image tag.
     *
     * @since 1.0.0
     */
    public function get_supported_fields()
    {
        return [
            'image',
        ];
    }
}
