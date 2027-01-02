<?php

namespace Elemacy\Modules\DynamicTags;

defined('ABSPATH') || exit;

use Elemacy\Core\Module;
use Elemacy\Modules\DynamicTags\Services\TagManager;

/**
 * Module that provides Elemacy's Elementor dynamic tags.
 *
 * @since 1.0.0
 */
class DynamicTags extends Module
{
    /**
     * Returns the Dynamic Tags module's slug.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'dynamic-tags';
    }

    /**
     * Returns true, so the Dynamic Tags module is on by default.
     *
     * @since 1.0.0
     */
    public function is_default_active(): bool
    {
        return true;
    }

    /**
     * Returns the Dynamic Tags module's title.
     *
     * @since 1.0.0
     */
    public function get_title(): string
    {
        return __('Dynamic Tags', 'elemacy');
    }

    /**
     * Returns the Dynamic Tags module's icon name.
     *
     * @since 1.0.0
     */
    public function get_icon(): string
    {
        return 'plug';
    }

    /**
     * Returns the Dynamic Tags module's description.
     *
     * @since 1.0.0
     */
    public function get_description(): string
    {
        return __('Pull live post, site, author, archive and WooCommerce data into any Elementor element.', 'elemacy');
    }

    /**
     * Returns true, marking the Dynamic Tags module as headless.
     *
     * @since 1.0.0
     */
    public function is_headless(): bool
    {
        return true;
    }

    /**
     * Hooks the dynamic tag registration.
     *
     * @since 1.0.0
     */
    public function boot(): void
    {
        (new TagManager())->register_hooks();
    }
}
