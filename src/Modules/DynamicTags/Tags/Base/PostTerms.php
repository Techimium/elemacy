<?php
namespace Elemacy\Modules\DynamicTags\Tags\Base;

use Elementor\Controls_Manager;
use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dynamic tag that outputs the current post's terms.
 *
 * @since 1.0.0
 */
class PostTerms extends Tag
{
    /**
     * Returns the Post Terms tag's name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-post-terms';
    }

    /**
     * Returns the Post Terms tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('Post Terms', 'elemacy');
    }

    /**
     * Returns the panel group of the Post Terms tag.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the value categories of the Post Terms tag.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::TEXT_CATEGORY];
    }

    /**
     * Registers the taxonomy, separator and link controls.
     *
     * @since 1.0.0
     */
    protected function register_controls()
    {
        $this->add_control(
            'taxonomy',
            [
                'label' => esc_html__('Taxonomy', 'elemacy'),
                'type' => Controls_Manager::SELECT,
                'options' => $this->get_taxonomies_array(),
                'default' => 'post_tag',
            ]
        );

        $this->add_control(
            'separator',
            [
                'label' => esc_html__('Separator', 'elemacy'),
                'type' => Controls_Manager::TEXT,
                'default' => ', ',
                'ai' => [
                    'active' => false,
                ],
            ]
        );

        $this->add_control(
            'link',
            [
                'label' => esc_html__('Link', 'elemacy'),
                'type' => Controls_Manager::SWITCHER,
                'default' => '',
            ]
        );
    }

    /**
     * Prints the post's terms of the chosen taxonomy, linked or as plain names.
     *
     * @since 1.0.0
     */
    public function render()
    {
        $taxonomy = $this->get_settings('taxonomy');
        $separator = $this->get_settings('separator');

        if (empty($taxonomy)) {
            return;
        }

        if ('yes' === $this->get_settings('link')) {
            $value = get_the_term_list(get_the_ID(), $taxonomy, '', $separator);

            if (is_wp_error($value) || empty($value)) {
                return;
            }

            echo wp_kses_post($value);
            return;
        }

        $terms = get_the_terms(get_the_ID(), $taxonomy);

        if (is_wp_error($terms) || empty($terms)) {
            return;
        }

        $names = wp_list_pluck($terms, 'name');

        echo esc_html(implode($separator, $names));
    }

    /**
     * Returns select options of the taxonomies available in navigation menus.
     *
     * @since 1.0.0
     */
    protected function get_taxonomies_array()
    {
        $taxonomies = get_taxonomies(['show_in_nav_menus' => true], 'objects');
        $options = [];

        foreach ($taxonomies as $taxonomy) {
            $options[$taxonomy->name] = $taxonomy->label;
        }

        return $options;
    }
}
