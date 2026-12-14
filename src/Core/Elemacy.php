<?php

namespace Elemacy\Core;

if (!defined('ABSPATH')) {
    exit;
}

use Elemacy\Core\Contracts\ServiceProviderInterface;
use Elemacy\Core\Providers\CoreServiceProvider;
use Elemacy\Http\Route;
use Elemacy\Core\Contracts\ProviderRegistrarInterface;

/**
 * The composition root: connects the plugin's parts in order and holds no
 * feature logic itself. Site setup lives in SiteInstaller, module loading in
 * ModuleLoader; everything Core attaches to WordPress lives in
 * CoreServiceProvider's bootstraps.
 *
 * @since 1.0.0
 */
class Elemacy implements ProviderRegistrarInterface
{
    /**
     * Stores the single plugin instance.
     *
     * @since 1.0.0
     *
     * @var static
     */
    protected static $instance = null;

    /**
     * Service providers queued for this request.
     *
     * @since 1.0.0
     *
     * @var ServiceProviderInterface[]
     */
    protected array $providers = [];

    /**
     * Guards the whole bootstrap: every step in init — provider
     * registration/boot, module loading — assumes it runs exactly once per
     * request. It is also what boots each provider at most once, so a
     * provider never has to defend itself against a second boot.
     *
     * @since 1.0.0
     *
     * @var bool
     */
    protected bool $initialized = false;

    /**
     * Sets up the activation hooks, core provider and startup action.
     *
     * @since 1.0.0
     */
    protected function __construct()
    {
        // Resolved now, while the plugin file loads, so the activation hook
        // can still attach. Auto-wired: no provider has registered yet.
        $this->site_installer()->register_hooks();

        $this->subscribe_own_provider();
        add_action('plugins_loaded', [$this, 'init']);
    }

    /**
     * Free registers its own core provider through the same
     * REGISTER_PROVIDERS_ACTION extension point an add-on would use,
     * proving the mechanism works uniformly rather than special-casing
     * Free's own services — subscribed here (the constructor, which runs
     * as soon as this file's plugin bootstrap requires it) so it fires
     * whenever init() later does, the same way Pro's own subscription does.
     *
     * @since 1.0.0
     */
    protected function subscribe_own_provider(): void
    {
        add_action(Hooks::REGISTER_PROVIDERS_ACTION, function (ProviderRegistrarInterface $elemacy) {
            $elemacy->register_provider(new CoreServiceProvider());
        });
    }

    /**
     * Queues a provider for the current request's register()/boot() cycle.
     * Called by REGISTER_PROVIDERS_ACTION listeners (Free's own subscriber
     * above, and any add-on's), never directly by application code.
     *
     * @since 1.0.0
     */
    public function register_provider(ServiceProviderInterface $provider): void
    {
        $this->providers[] = $provider;
    }

    /**
     * Returns the single plugin instance.
     *
     * @since 1.0.0
     */
    public static function get_instance(): self
    {
        if (static::$instance === null) {
            static::$instance = new static();
        }

        return static::$instance;
    }

    /**
     * Starts the plugin once: runs providers, version sync and modules.
     *
     * @since 1.0.0
     */
    public function init()
    {
        if ($this->initialized) {
            return;
        }

        if (!$this->check_requirements()) {
            return;
        }

        $this->initialized = true;

        $this->site_installer()->seed_current_site_if_missing();
        Route::set_namespace('elemacy/v1');

        /**
         * Fires so that service providers can be registered before boot.
         *
         * @since 1.0.0
         */
        do_action(Hooks::REGISTER_PROVIDERS_ACTION, $this);

        $this->register_providers();
        $this->boot_providers();

        $this->site_installer()->sync_version();
        Container::instance()->make(ModuleLoader::class)->load();

        /**
         * Fires once the plugin's providers and modules have been loaded.
         *
         * @since 1.0.0
         */
        do_action(Hooks::LOADED_ACTION);
    }

    /**
     * Phase one of every registered provider: bindings and
     * stable feature descriptors only, before any provider's boot() runs —
     * so a provider's boot() can rely on every other enabled provider's own
     * registration already being complete regardless of registration order.
     *
     * @since 1.0.0
     */
    protected function register_providers(): void
    {
        foreach ($this->providers as $provider) {
            $provider->register(Container::instance());
        }
    }

    /**
     * Phase two: attaches WordPress hooks. Runs once per request because
     * init() does.
     *
     * @since 1.0.0
     */
    protected function boot_providers(): void
    {
        foreach ($this->providers as $provider) {
            $provider->boot();
        }
    }

    /**
     * The container-shared manager ModuleLoader loads into. Safe to call
     * before init() or after a failed requirements check: it then returns a
     * manager that simply has no modules.
     *
     * @since 1.0.0
     */
    public function get_module_manager(): ModuleManager
    {
        return Container::instance()->singleton(ModuleManager::class);
    }

    /**
     * Returns the shared site installer.
     *
     * @since 1.0.0
     */
    protected function site_installer(): SiteInstaller
    {
        return Container::instance()->singleton(SiteInstaller::class);
    }

    /**
     * Checks whether the Elementor requirements are met.
     *
     * @since 1.0.0
     */
    public function check_requirements(): bool
    {
        return CompatibilityChecker::instance()->check();
    }

    /**
     * Creates the plugin instance if needed and returns it.
     *
     * @since 1.0.0
     */
    public static function boot()
    {
        return static::get_instance();
    }
}
