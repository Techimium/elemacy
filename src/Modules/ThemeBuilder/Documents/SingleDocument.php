<?php

namespace Elemacy\Modules\ThemeBuilder\Documents;

defined('ABSPATH') || exit;

use Elemacy\Conditions\ConditionRepository;
use Elemacy\Elementor\Documents\SinglePostPreviewDocument;

/**
 * Elementor document for Single templates. A single template renders one post
 * of its matched type, so it previews against a single real post chosen in
 * Preview Settings.
 *
 * @since 1.0.0
 */
class SingleDocument extends SinglePostPreviewDocument
{
    /**
     * Returns the Elementor document type of Single templates.
     *
     * @since 1.0.0
     */
    public static function get_type()
    {
        return 'elemacy_single';
    }

    /**
     * Returns the Single document's name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy_single';
    }

    /**
     * Returns the Single document's title.
     *
     * @since 1.0.0
     */
    public static function get_title()
    {
        return esc_html__('Single', 'elemacy');
    }

    /**
     * Returns the Single document's plural title.
     *
     * @since 1.0.0
     */
    public static function get_plural_title()
    {
        return esc_html__('Singles', 'elemacy');
    }

    /**
     * Returns the Single document's properties, kept out of Elementor's library.
     *
     * @since 1.0.0
     */
    public static function get_properties()
    {
        $properties = parent::get_properties();

        $properties['support_kit']     = true;
        $properties['show_in_library'] = false;
        $properties['admin_tab_group'] = '';

        return $properties;
    }

    /**
     * The post types named by this template's included "Singular" rules, so
     * its Auto preview shows the newest post of the type it displays for.
     * "Singular: All" names none.
     *
     * @since 1.0.0
     *
     * @return string[]
     */
    protected function preview_post_types(): array
    {
        $types = [];

        foreach ((new ConditionRepository())->get((int) $this->get_main_id()) as $rule) {
            if ($rule->is_include() && 'singular/post_type' === $rule->type && is_string($rule->value) && '' !== $rule->value) {
                $types[] = $rule->value;
            }
        }

        return array_values(array_unique($types));
    }

    /**
     * Prints the template inside the main query's loop when it shows the
     * viewed post. The last have_posts() puts the query back at its start.
     *
     * @since 1.0.0
     *
     * @param array|null $elements_data
     */
    public function print_elements_with_wrapper($elements_data = null)
    {
        global $wp_query;

        if (!$this->shows_the_viewed_post()) {
            parent::print_elements_with_wrapper($elements_data);

            return;
        }

        try {
            while (have_posts()) {
                the_post();
                parent::print_elements_with_wrapper($elements_data);
            }
        } finally {
            // Still in the loop only when the template failed to render.
            if ($wp_query->in_the_loop) {
                $wp_query->rewind_posts();
                $wp_query->in_the_loop = false;
            }
        }
    }

    /**
     * Whether this render is the page of the one post the main query holds and
     * has not started looping over. Not so in the editor preview, on the
     * template's own URL, or inside a list.
     *
     * @since 1.0.0
     */
    private function shows_the_viewed_post(): bool
    {
        global $wp_query;

        return is_main_query()
            && is_singular()
            && 1 === $wp_query->post_count
            && -1 === $wp_query->current_post
            && get_the_ID() === get_queried_object_id()
            && get_the_ID() !== (int) $this->get_main_id();
    }
}
