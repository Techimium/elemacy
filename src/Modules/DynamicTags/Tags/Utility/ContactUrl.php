<?php
namespace Elemacy\Modules\DynamicTags\Tags\Utility;

use Elementor\Controls_Manager;
use Elementor\Core\DynamicTags\Data_Tag;
use Elementor\Modules\DynamicTags\Module;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dynamic tag that builds an email, phone or SMS link.
 *
 * @since 1.0.0
 */
class ContactUrl extends Data_Tag
{
    /**
     * Returns the Contact URL tag's unique name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-contact-url';
    }

    /**
     * Returns the Contact URL tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('Contact URL', 'elemacy');
    }

    /**
     * Returns the group the Contact URL tag is listed under.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the control categories the Contact URL tag can feed.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::URL_CATEGORY];
    }

    /**
     * Registers the Contact URL tag's type and value controls.
     *
     * @since 1.0.0
     */
    protected function register_controls()
    {
        $this->add_control(
            'type',
            [
                'label' => esc_html__('Type', 'elemacy'),
                'type' => Controls_Manager::SELECT,
                'options' => [
                    'mailto' => esc_html__('Email', 'elemacy'),
                    'tel' => esc_html__('Phone', 'elemacy'),
                    'sms' => esc_html__('SMS', 'elemacy'),
                ],
                'default' => 'mailto',
            ]
        );

        $this->add_control(
            'value',
            [
                'label' => esc_html__('Value', 'elemacy'),
                'type' => Controls_Manager::TEXT,
                'placeholder' => 'name@example.com',
                'ai' => [
                    'active' => false,
                ],
            ]
        );
    }

    /**
     * Returns a sanitized mailto, tel or sms link built from the settings.
     *
     * @since 1.0.0
     */
    public function get_value(array $options = [])
    {
        $value = trim($this->get_settings('value'));

        if (empty($value)) {
            return '';
        }

        switch ($this->get_settings('type')) {
            case 'mailto':
                return 'mailto:' . sanitize_email($value);

            case 'tel':
            case 'sms':
                return $this->get_settings('type') . ':' . preg_replace('/[^0-9+]/', '', $value);

            default:
                return '';
        }
    }
}
