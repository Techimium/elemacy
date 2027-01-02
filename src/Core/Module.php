<?php

namespace Elemacy\Core;

defined('ABSPATH') || exit;

use Elemacy\Core\Contracts\ContainerInterface;
use Elemacy\Core\Contracts\ServiceProviderInterface;

/**
 * A feature module is a service provider with an identity: register binds what
 * it shares, boot attaches its behavior. ModuleManager runs every active
 * module's register before any module's boot. See docs/ARCHITECTURE.md § Boot
 * lifecycle.
 *
 * @since 1.0.0
 */
abstract class Module implements ServiceProviderInterface
{
    /**
     * Returns the unique slug that identifies the module.
     *
     * @since 1.0.0
     */
    abstract public function get_name(): string;

    /**
     * Returns the module's readable title.
     *
     * @since 1.0.0
     */
    abstract public function get_title(): string;

    /**
     * Returns the name of the icon shown for the module in the admin.
     *
     * @since 1.0.0
     */
    abstract public function get_icon(): string;

    /**
     * Returns a short description of what the module does.
     *
     * @since 1.0.0
     */
    abstract public function get_description(): string;

    /**
     * Binds the services this module shares. Nothing by default.
     *
     * @since 1.0.0
     */
    public function register(ContainerInterface $container): void
    {
    }

    /**
     * Attaches this module's hooks and registrations.
     *
     * @since 1.0.0
     */
    abstract public function boot(): void;

    /**
     * Registers the module's REST and AJAX routes, none by default.
     *
     * @since 1.0.0
     */
    public function register_routes() {
    }

    /**
     * Registers the module's scripts and styles, none by default.
     *
     * @since 1.0.0
     */
    public function register_assets() {
    }

    /**
     * The widgets this module ships, in the shape of a `Config/widgets.php`
     * entry (`name`, `title`, `icon`, `class`, optional `requires`). The widget
     * platform registers them only while this module is active. None by
     * default; a module with widgets returns its own `Config/widgets.php`.
     *
     * @since 1.0.0
     *
     * @return array<int, array<string, mixed>>
     */
    public function get_widgets(): array
    {
        return [];
    }

    /**
     * Runs when the module is switched on, doing nothing by default.
     *
     * @since 1.0.0
     */
    public function on_enable(): void {
    }

    /**
     * Runs when the module is switched off, doing nothing by default.
     *
     * @since 1.0.0
     */
    public function on_disable(): void {
    }

    /**
     * Checks whether the module stays on whatever the saved choice is.
     *
     * @since 1.0.0
     */
    public function is_always_active(): bool
    {
        return false;
    }

    /**
     * Whether this module is switched on when a site is seeded, i.e. a site
     * that has no saved module preferences yet. Each module owns this answer
     * so that seeding never needs a separate list of slugs to drift out of
     * sync with get_name(). Unlike is_always_active(), it is only ever
     * consulted at seeding time: an administrator can disable a
     * default-active module afterwards like any other.
     *
     * @since 1.0.0
     */
    public function is_default_active(): bool
    {
        return false;
    }

    /**
     * Checks whether the module has no admin page of its own.
     *
     * @since 1.0.0
     */
    public function is_headless(): bool
    {
        return false;
    }

    /**
     * Returns the badge label shown on the module card, or null.
     *
     * @since 1.0.0
     */
    public function get_badge(): ?string
    {
        return null;
    }

    /**
     * Returns the module's Learn more link, or null.
     *
     * @since 1.0.0
     */
    public function get_url(): ?string
    {
        return null;
    }

    /**
     * Checks whether the module is only a locked stand-in.
     *
     * @since 1.0.0
     */
    public function is_placeholder(): bool
    {
        return false;
    }
}
