<?php

namespace Elemacy\Widgets\SiteLogo;

defined('ABSPATH') || exit;

/**
 * Finds the image that the Site Logo widget shows.
 *
 * @since 1.0.0
 */
class LogoResolver
{
    /**
     * Returns the logo's attachment ID from the chosen source, or 0.
     *
     * @since 1.0.0
     */
    public function resolve(array $settings): int
    {
        $source = $settings['logo_source'] ?? 'custom_logo';

        switch ($source) {
            case 'custom_logo':
                return (int) get_theme_mod('custom_logo');
            case 'custom':
                return (int) ($settings['image']['id'] ?? 0);
            default:
                return 0;
        }
    }
}
