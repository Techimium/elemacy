<?php

namespace Elemacy\Modules\ThemeBuilder\Contracts;

defined('ABSPATH') || exit;

/**
 * A theme adapter, registered through
 * {@see \Elemacy\Core\Hooks::THEME_BUILDER_COMPATIBILITY_REGISTER_ACTION}.
 *
 * @since 1.0.0
 */
interface ThemeCompatibilityInterface
{
    /**
     * Register theme-specific header/footer overrides.
     *
     * @since 1.0.0
     */
    public function register(ThemeChromeInterface $manager): void;
}
