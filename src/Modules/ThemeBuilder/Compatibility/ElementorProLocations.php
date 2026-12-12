<?php

namespace Elemacy\Modules\ThemeBuilder\Compatibility;

defined('ABSPATH') || exit;

/**
 * Which Theme Builder locations Elementor Pro's own Theme Builder serves on
 * this request, so Elemacy leaves those to it rather than printing a second
 * document shell or a second header. Asked through Elementor Pro's public
 * `elementor_location_exits()`, the function themes use for the same purpose.
 *
 * @since 1.0.0
 */
final class ElementorProLocations
{
    /**
     * Elemacy template type => Elementor Pro location. Pro serves 404 pages
     * from its `single` location and search results from `archive`.
     *
     * @since 1.0.0
     */
    private const LOCATIONS = [
        'header'  => 'header',
        'footer'  => 'footer',
        'single'  => 'single',
        '404'     => 'single',
        'archive' => 'archive',
        'search'  => 'archive',
    ];

    /**
     * Cached answers of whether Elementor Pro serves each location.
     *
     * @since 1.0.0
     *
     * @var array<string, bool> Pro location => whether Pro serves it on this request.
     */
    private array $served = [];

    /**
     * Whether Elementor Pro's Theme Builder is loaded at all.
     *
     * @since 1.0.0
     */
    public static function is_active(): bool
    {
        return function_exists('elementor_location_exits');
    }

    /**
     * Whether Elementor Pro has a template matching this request for the
     * location Elemacy calls $type. Never true before the main query has
     * run, since Pro's conditions read it.
     *
     * @since 1.0.0
     */
    public function serves(string $type): bool
    {
        $location = self::LOCATIONS[$type] ?? null;

        if (null === $location || !self::is_active() || !did_action('wp')) {
            return false;
        }

        if (!array_key_exists($location, $this->served)) {
            $this->served[$location] = (bool) elementor_location_exits($location, true);
        }

        return $this->served[$location];
    }

    /**
     * The get_header/get_footer priority at which Elementor Pro's own fallback
     * prints the document shell for $side on this request, or null when it
     * does not. That fallback (Pro's `theme_support` component) serves themes
     * that register no Pro locations: once Pro has a header or a footer
     * template it hooks both get_header and get_footer, printing the doctype
     * through body-open on one and wp_footer through `</html>` on the other,
     * and discarding the theme's file on each, even on a side Pro has no
     * template for. Its hooks are added on `template_redirect`, so this is
     * meaningful only once the page template is loading.
     *
     * @since 1.0.0
     */
    public static function shell_priority(string $side): ?int
    {
        if (
            !in_array($side, ['header', 'footer'], true) || !function_exists('has_action')
            || !class_exists('\ElementorPro\Modules\ThemeBuilder\Module')
        ) {
            return null;
        }

        $module = \ElementorPro\Modules\ThemeBuilder\Module::instance();
        $support = is_object($module) && method_exists($module, 'get_component') ? $module->get_component('theme_support') : null;
        if (!is_object($support)) {
            return null;
        }

        $priority = has_action("get_{$side}", [$support, "get_{$side}"]);

        return false === $priority ? null : (int) $priority;
    }

    /**
     * Lets the next request ask Elementor Pro again.
     *
     * @since 1.0.0
     */
    public function forget(): void
    {
        $this->served = [];
    }
}
