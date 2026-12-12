<?php

namespace Elemacy\Support;

defined('ABSPATH') || exit;

use Elemacy\Core\Hooks;

/**
 * Public post types Elemacy treats as user content, with the Elementor / Elemacy
 * internal post types filtered out. Shared by the display-conditions engine and the
 * editor preview pickers, so it lives in Support rather than under either feature.
 *
 * @since 1.0.0
 */
class PostTypes
{
    /**
     * Public post types that are never offered as user content.
     *
     * @since 1.0.0
     */
    protected const EXCLUDED = ['attachment', 'elementor_library', 'e-floating-buttons'];

    /**
     * Public post types as `[{value, label}, ...]`, e.g. for a control's options.
     *
     * @since 1.0.0
     *
     * @return array<int, array{value: string, label: string}>
     */
    public static function as_sub_values(): array
    {
        /**
         * Filters the post types Elemacy leaves out of its post type lists.
         *
         * @since 1.0.0
         */
        // CONDITIONS_EXCLUDED_POST_TYPES_FILTER is the canonical "post types Elemacy
        // ignores" hook; named for conditions, but shared by every consumer here.
        $excluded   = apply_filters(Hooks::CONDITIONS_EXCLUDED_POST_TYPES_FILTER, static::EXCLUDED);
        $post_types = get_post_types(['public' => true], 'objects');
        $values     = [];

        foreach ($post_types as $pt) {
            if (in_array($pt->name, $excluded, true)) {
                continue;
            }

            $values[] = [
                'value' => $pt->name,
                'label' => $pt->labels->singular_name ?? $pt->label,
            ];
        }

        return $values;
    }

    /**
     * Public post type slugs (same exclusions as as_sub_values()).
     *
     * @since 1.0.0
     *
     * @return string[]
     */
    public static function public_names(): array
    {
        return array_map(
            static fn (array $post_type): string => $post_type['value'],
            static::as_sub_values()
        );
    }

    /**
     * Public hierarchical post type slugs, e.g. pages (same exclusions as
     * as_sub_values()).
     *
     * @since 1.0.0
     *
     * @return string[]
     */
    public static function hierarchical_names(): array
    {
        /** This filter is documented in elemacy/src/Support/PostTypes.php */
        $excluded = apply_filters(Hooks::CONDITIONS_EXCLUDED_POST_TYPES_FILTER, static::EXCLUDED);
        $types    = get_post_types(
            [
                'public'       => true,
                'hierarchical' => true,
            ],
            'names'
        );

        return array_values(array_diff($types, $excluded));
    }
}
