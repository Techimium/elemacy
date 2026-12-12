<?php

namespace Elemacy\Conditions\Support;

defined('ABSPATH') || exit;

use Elemacy\Core\Hooks;
use WP_Taxonomy;

/**
 * Public taxonomies used to fan out the per-taxonomy conditions — "In {Tax}"
 * (singular) and "{Tax} Archive".
 *
 * @since 1.0.0
 */
class Taxonomies
{
    /**
     * Taxonomies left out of the per-taxonomy conditions by default.
     *
     * @since 1.0.0
     */
    protected const EXCLUDED = [
        'nav_menu',
        'link_category',
        'post_format',
        'elementor_library_type',
        'elementor_library_category',
        'wp_theme',
        'wp_template_part_area',
    ];

    /**
     * Public taxonomy objects, minus internal / Elementor ones.
     *
     * @since 1.0.0
     *
     * @return WP_Taxonomy[]
     */
    public static function public_objects(): array
    {
        /**
         * Filters the taxonomy names left out of the per-taxonomy conditions.
         *
         * @since 1.0.0
         */
        $excluded   = apply_filters(Hooks::CONDITIONS_EXCLUDED_TAXONOMIES_FILTER, static::EXCLUDED);
        $taxonomies = get_taxonomies(['public' => true], 'objects');

        return array_values(array_filter(
            $taxonomies,
            static fn(WP_Taxonomy $taxonomy): bool => !in_array($taxonomy->name, $excluded, true)
        ));
    }
}
