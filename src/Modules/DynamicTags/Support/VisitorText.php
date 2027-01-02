<?php

namespace Elemacy\Modules\DynamicTags\Support;

defined('ABSPATH') || exit;

/**
 * Text a visitor supplied, such as a request parameter or a search term.
 *
 * @since 1.0.0
 */
final class VisitorText
{
    /**
     * Returns escaped HTML with its square brackets written as entities, so
     * the text is shown as typed and never runs as a shortcode.
     *
     * @since 1.0.0
     */
    public static function without_shortcodes(string $escaped_html): string
    {
        return str_replace(['[', ']'], ['&#091;', '&#093;'], $escaped_html);
    }
}
