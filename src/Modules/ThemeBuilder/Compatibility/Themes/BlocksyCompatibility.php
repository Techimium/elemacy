<?php

namespace Elemacy\Modules\ThemeBuilder\Compatibility\Themes;

defined('ABSPATH') || exit;

use Elemacy\Modules\ThemeBuilder\Compatibility\HookedThemeCompatibility;
/**
 * Blocksy switches its header and footer builders off through its own
 * filters, and the template renders where they would have started.
 *
 * @since 1.0.0
 */
class BlocksyCompatibility extends HookedThemeCompatibility
{
    /**
     * Returns the Blocksy hooks where the header and footer templates render.
     *
     * @since 1.0.0
     */
    protected function chrome_locations(): array
    {
        return [
            'header' => [
                'hook'     => 'blocksy:header:before',
                'priority' => 5,
            ],
            'footer' => [
                'hook'     => 'blocksy:footer:before',
                'priority' => 5,
            ],
        ];
    }

    /**
     * Returns the Blocksy filters that turn off its header and footer builders.
     *
     * @since 1.0.0
     */
    protected function chrome_switches(): array
    {
        return [
            'header' => ['blocksy:builder:header:enabled'],
            'footer' => ['blocksy:builder:footer:enabled'],
        ];
    }
}
