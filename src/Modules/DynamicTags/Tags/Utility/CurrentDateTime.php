<?php
namespace Elemacy\Modules\DynamicTags\Tags\Utility;

use Elementor\Controls_Manager;
use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dynamic tag that shows the current date or time.
 *
 * @since 1.0.0
 */
class CurrentDateTime extends Tag
{
    /**
     * Returns the Current Date Time tag's unique name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-current-date-time';
    }

    /**
     * Returns the Current Date Time tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('Current Date Time', 'elemacy');
    }

    /**
     * Returns the group the Current Date Time tag is listed under.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the control categories the Current Date Time tag can feed.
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
     * Registers the Current Date Time tag's format controls.
     *
     * @since 1.0.0
     */
    protected function register_controls()
    {
        $this->add_control(
            'format',
            [
                'label' => esc_html__('Format', 'elemacy'),
                'type' => Controls_Manager::SELECT,
                'options' => [
                    'default' => esc_html__('Default', 'elemacy'),
                    'F j, Y' => wp_date('F j, Y'),
                    'Y-m-d' => wp_date('Y-m-d'),
                    'm/d/Y' => wp_date('m/d/Y'),
                    'd/m/Y' => wp_date('d/m/Y'),
                    'g:i a' => wp_date('g:i a'),
                    'custom' => esc_html__('Custom', 'elemacy'),
                ],
                'default' => 'default',
            ]
        );

        $this->add_control(
            'custom_format',
            [
                'label' => esc_html__('Custom Format', 'elemacy'),
                'default' => '',
                'description' => sprintf(
                    '<a href="%s" target="_blank">%s</a>',
                    esc_url('https://go.elementor.com/wordpress-date-time/'),
                    esc_html__('Documentation on date and time formatting', 'elemacy')
                ),
                'condition' => [
                    'format' => 'custom',
                ],
                'ai' => [
                    'active' => false,
                ],
            ]
        );
    }

    /**
     * Prints the current date in the site's time zone and the chosen format.
     *
     * @since 1.0.0
     */
    public function render()
    {
        $format = $this->get_settings('format');

        if ('default' === $format) {
            $date_format = get_option('date_format');
        } elseif ('custom' === $format) {
            $date_format = $this->get_settings('custom_format');
        } else {
            $date_format = $format;
        }

        echo esc_html(wp_date($date_format));
    }
}
