<?php

namespace Elemacy\Modules\ThemeBuilder\Compatibility\Themes;

defined('ABSPATH') || exit;

use Elemacy\Modules\ThemeBuilder\Compatibility\HookedThemeCompatibility;
/**
 * GeneratePress prints its header on `generate_header` and its footer (with
 * the footer widgets) on `generate_footer`. Its top bar and its navigation,
 * when positioned above or below the header rather than inside it, hang on
 * `generate_before_header`/`generate_after_header`, which also carry page
 * content (the page hero), so those are named one by one.
 *
 * @since 1.0.0
 */
class GeneratePressCompatibility extends HookedThemeCompatibility
{
    /**
     * Returns the GeneratePress hooks where the header and footer templates render.
     *
     * @since 1.0.0
     */
    protected function chrome_locations(): array
    {
        return [
            'header' => ['hook' => 'generate_header'],
            'footer' => ['hook' => 'generate_footer'],
        ];
    }

    /**
     * Returns the GeneratePress hooks whose theme callbacks are all header or footer.
     *
     * @since 1.0.0
     */
    protected function chrome_hooks(): array
    {
        return [
            'header' => ['generate_header' => PHP_INT_MAX],
            'footer' => ['generate_footer' => PHP_INT_MAX],
        ];
    }

    /**
     * Returns the GeneratePress top bar and navigation callbacks to remove by name.
     *
     * @since 1.0.0
     */
    protected function chrome_callbacks(): array
    {
        return [
            'header' => [
                ['generate_before_header', 'generate_top_bar', 5],
                ['generate_before_header', 'generate_add_navigation_before_header', 5],
                ['generate_after_header', 'generate_add_navigation_after_header', 5],
            ],
        ];
    }
}
