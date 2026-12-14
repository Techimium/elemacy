<?php

namespace Elemacy\Modules\CustomCss;

defined('ABSPATH') || exit;

use Elemacy\Core\Module;
use Elemacy\Modules\CustomCss\Services\CustomCssManager;
use Elemacy\Modules\CustomCss\Services\FrontendAssets;

/**
 * Module that adds custom CSS controls to Elementor elements and pages.
 *
 * @since 1.0.0
 */
class CustomCss extends Module
{
    /**
     * Returns the Custom CSS module's slug.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'custom-css';
    }

    /**
     * Returns true, so the Custom CSS module is on by default.
     *
     * @since 1.0.0
     */
    public function is_default_active(): bool
    {
        return true;
    }

    /**
     * Returns the Custom CSS module's title.
     *
     * @since 1.0.0
     */
    public function get_title(): string
    {
        return __('Custom CSS', 'elemacy');
    }

    /**
     * Returns the Custom CSS module's icon name.
     *
     * @since 1.0.0
     */
    public function get_icon(): string
    {
        return 'file-cog';
    }

    /**
     * Returns the Custom CSS module's description.
     *
     * @since 1.0.0
     */
    public function get_description(): string
    {
        return __('Add custom CSS controls to Elementor elements and pages.', 'elemacy');
    }

    /**
     * Returns true, marking the Custom CSS module as headless.
     *
     * @since 1.0.0
     */
    public function is_headless(): bool
    {
        return true;
    }

    /**
     * Sets up the custom CSS assets and controls.
     *
     * @since 1.0.0
     */
    public function boot(): void
    {
        new FrontendAssets();
        new CustomCssManager();
    }
}
