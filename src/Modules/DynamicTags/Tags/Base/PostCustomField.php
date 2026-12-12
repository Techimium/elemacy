<?php
namespace Elemacy\Modules\DynamicTags\Tags\Base;

use Elementor\Controls_Manager;
use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

/**
 * Dynamic tag that outputs a custom field of the current post.
 *
 * @since 1.0.0
 */
class PostCustomField extends Tag
{
    /**
     * Returns the Post Custom Field tag's name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-post-custom-field';
    }

    /**
     * Returns the Post Custom Field tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('Post Custom Field', 'elemacy');
    }

    /**
     * Returns the panel group of the Post Custom Field tag.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the value categories of the Post Custom Field tag.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [
            Module::TEXT_CATEGORY,
            Module::URL_CATEGORY,
            Module::POST_META_CATEGORY,
            Module::COLOR_CATEGORY,
            Module::DATETIME_CATEGORY,
            Module::MEDIA_CATEGORY,
        ];
    }

    /**
     * Returns the setting shown in the Post Custom Field tag's panel preview.
     *
     * @since 1.0.0
     */
    public function get_panel_template_setting_key()
    {
        return 'key';
    }

    /**
     * Returns true, telling Elementor this tag needs its settings filled in.
     *
     * @since 1.0.0
     */
    public function is_settings_required()
    {
        return true;
    }

    /**
     * Registers the key selector and the custom key input.
     *
     * @since 1.0.0
     */
    protected function register_controls()
    {
        $this->add_control(
            'key',
            [
                'label' => esc_html__('Key', 'elemacy'),
                'type' => Controls_Manager::SELECT,
                'options' => $this->get_custom_keys_array(),
            ]
        );

        $this->add_control(
            'custom_key',
            [
                'label' => esc_html__('Custom Key', 'elemacy'),
                'type' => Controls_Manager::TEXT,
                'placeholder' => 'key',
                'condition' => [
                    'key' => '',
                ],
                'ai' => [
                    'active' => false,
                ],
            ]
        );
    }

    /**
     * Returns a custom field of the current post, or an empty string if not a string.
     *
     * @since 1.0.0
     */
    public function get_custom_field_value(string $key): string
    {
        $value = get_post_meta(get_the_ID(), $key, true);

        if (!is_string($value)) {
            return '';
        }

        return $value;
    }

    /**
     * Prints the value of the chosen or typed custom field.
     *
     * @since 1.0.0
     */
    public function render()
    {
        $key = $this->get_settings('key');

        if (empty($key)) {
            $key = $this->get_settings('custom_key');
        }

        if (empty($key)) {
            return;
        }

        $value = $this->get_custom_field_value($key);

        if (empty($value)) {
            return;
        }

        echo wp_kses_post($value);
    }

    /**
     * Returns select options of the current post's non-protected custom field keys.
     *
     * @since 1.0.0
     */
    protected function get_custom_keys_array()
    {
        $custom_keys = get_post_custom_keys();
        $options = [
            '' => esc_html__('Select...', 'elemacy'),
        ];

        if (!empty($custom_keys)) {
            foreach ($custom_keys as $custom_key) {
                if ('_' !== substr($custom_key, 0, 1)) {
                    $options[$custom_key] = $custom_key;
                }
            }
        }

        return $options;
    }
}
