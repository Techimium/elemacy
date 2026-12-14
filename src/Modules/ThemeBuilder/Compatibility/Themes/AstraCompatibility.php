<?php

namespace Elemacy\Modules\ThemeBuilder\Compatibility\Themes;

defined('ABSPATH') || exit;

use Elemacy\Modules\ThemeBuilder\Compatibility\HookedThemeCompatibility;
/**
 * Astra prints its header and footer, classic or from its header/footer
 * builder, from callbacks on `astra_header` and `astra_footer`.
 *
 * @since 1.0.0
 */
class AstraCompatibility extends HookedThemeCompatibility
{
    /**
     * Returns the Astra hooks where the header and footer templates render.
     *
     * @since 1.0.0
     */
    protected function chrome_locations(): array
    {
        return [
            'header' => ['hook' => 'astra_header'],
            'footer' => ['hook' => 'astra_footer'],
        ];
    }

    /**
     * Returns the Astra hooks whose theme callbacks make up the header and footer.
     *
     * @since 1.0.0
     */
    protected function chrome_hooks(): array
    {
        return [
            'header' => ['astra_header' => PHP_INT_MAX],
            'footer' => ['astra_footer' => PHP_INT_MAX],
        ];
    }
}
