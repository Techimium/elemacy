<?php

namespace Elemacy\Elementor\Support;

defined('ABSPATH') || exit;

/**
 * Whether one of Elementor's own widget classes is part of the installed
 * Elementor.
 *
 * Elementor loads its built-in widget classes only while it registers widgets
 * (Widgets_Manager::init_widgets() includes `includes/widgets/<slug>.php`),
 * and its autoloader cannot find them by class name. So before that point a
 * plain class_exists() is false even though the class ships; the widget file
 * Elementor will include is the reliable signal. Once Elementor has started
 * registering widgets, only a loaded class counts, so a file that no longer
 * declares the class can never lead to a fatal error.
 *
 * @since 1.0.0
 */
final class CoreWidgetClass
{
    /**
     * Class name prefix of Elementor's built-in widgets.
     *
     * @since 1.0.0
     */
    private const PREFIX = 'Elementor\\Widget_';

    /**
     * Checks whether the installed Elementor ships the widget class.
     *
     * @since 1.0.0
     *
     * @param string      $class_name     A fully qualified class name, e.g. `Elementor\Widget_Accordion`.
     * @param string|null $elementor_path Elementor's directory; ELEMENTOR_PATH when null.
     */
    public static function exists(string $class_name, ?string $elementor_path = null): bool
    {
        $class_name = ltrim($class_name, '\\');

        if (class_exists($class_name)) {
            return true;
        }

        if (null === $elementor_path && defined('ELEMENTOR_PATH')) {
            $elementor_path = (string) ELEMENTOR_PATH;
        }

        if (did_action('elementor/widgets/register') || null === $elementor_path || 0 !== strpos($class_name, self::PREFIX)) {
            return false;
        }

        $slug = strtolower(str_replace('_', '-', substr($class_name, strlen(self::PREFIX))));

        return is_readable(rtrim($elementor_path, '/\\') . '/includes/widgets/' . $slug . '.php');
    }
}
