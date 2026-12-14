<?php

namespace Elemacy\Core;

if (!defined('ABSPATH')) {
    exit;
}

use Elemacy\Core\Constants\OptionKeys;
use Elemacy\Core\Multisite\SiteBatchIterator;
use Elemacy\TemplateLibrary\LibraryPostType;

/**
 * A site's install state: seeding its defaults (on activation, for a site
 * created under network activation, in bounded network batches, and as a
 * per-request safety net) and recording which release it last saw.
 *
 * Several of these paths run where the plugin's request bootstrap never does
 * — the activation request, and plugins_loaded@1 before any provider has
 * registered — so this class and its dependencies must stay buildable by the
 * container's auto-wiring alone. Never bind it, or anything it takes, in a
 * provider: the binding would not exist on those paths.
 *
 * @since 1.0.0
 */
class SiteInstaller
{
    /**
     * The site-count-independent option a bounded network activation leaves
     * behind when more sites remain than fit in one batch.
     *
     * @since 1.0.0
     */
    public const NETWORK_SEED_OFFSET_OPTION = 'elemacy_network_seed_offset';

    /**
     * Number of sites seeded in one batch after network activation.
     *
     * @since 1.0.0
     */
    public const NETWORK_SEED_BATCH_SIZE = 100;

    /**
     * Iterator that processes network sites in batches.
     *
     * @since 1.0.0
     *
     * @var SiteBatchIterator
     */
    protected SiteBatchIterator $sites;
    /**
     * Migrator that schedules the data migrations.
     *
     * @since 1.0.0
     *
     * @var Migrator
     */
    protected Migrator $migrator;

    /**
     * Sets up the installer with the site iterator and migrator.
     *
     * @since 1.0.0
     */
    public function __construct(SiteBatchIterator $sites, Migrator $migrator)
    {
        $this->sites = $sites;
        $this->migrator = $migrator;
    }

    /**
     * Must run while the plugin file loads: register_activation_hook()
     * attaches nothing once that moment has passed.
     *
     * @since 1.0.0
     */
    public function register_hooks(): void
    {
        register_activation_hook(ELEMACY_FILE, [$this, 'activate']);

        // Sites created after a network activation need the same seeding.
        add_action('wp_initialize_site', [$this, 'seed_new_site'], 10, 1);

        // Resumes a bounded network seed a prior activation request did not
        // finish, a small amount of work per request until exhausted —
        // never a second unbounded pass.
        add_action('plugins_loaded', [$this, 'resume_network_seeding'], 1);
    }

    /**
     * Seeds the site, or starts batched seeding on network activation.
     *
     * @since 1.0.0
     *
     * @param bool $network_wide
     */
    public function activate($network_wide = false): void
    {
        if (is_multisite() && $network_wide) {
            update_site_option(self::NETWORK_SEED_OFFSET_OPTION, 0);
            $this->continue_network_seeding();

            return;
        }

        $this->seed_site(true);
    }

    /**
     * Seeds a newly created site when the plugin is network active.
     *
     * @since 1.0.0
     *
     * @param \WP_Site|object $new_site
     */
    public function seed_new_site($new_site): void
    {
        if (!function_exists('is_plugin_active_for_network')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        if (!is_plugin_active_for_network(ELEMACY_PLUGIN_BASE)) {
            return;
        }

        switch_to_blog((int) $new_site->blog_id);

        try {
            $this->seed_site();
        } finally {
            restore_current_blog();
        }
    }

    /**
     * Continues an unfinished network seeding, if one is pending.
     *
     * @since 1.0.0
     */
    public function resume_network_seeding(): void
    {
        if (!is_multisite() || get_site_option(self::NETWORK_SEED_OFFSET_OPTION, false) === false) {
            return;
        }

        $this->continue_network_seeding();
    }

    /**
     * The safety net under both the bounded batch above and
     * wp_initialize_site: a site that is somehow still unseeded when it
     * receives its own real request (the batch has not reached it yet, or
     * predates this mechanism entirely) seeds itself here, once, on that
     * request — no coordination with the network-wide job required.
     *
     * @since 1.0.0
     */
    public function seed_current_site_if_missing(): void
    {
        if (get_option(OptionKeys::ACTIVE_MODULES, null) !== null) {
            return;
        }

        // Unlike seed_site(), no rewrite-rules flush: by the time a site
        // reaches its own normal request, the library CPT is already
        // registered through this plugin's ordinary per-request bootstrap
        // (independent of activation), so only the module-preferences option
        // itself was actually missing.
        add_option(OptionKeys::ACTIVE_MODULES, []);
    }

    /**
     * Two independent concerns: which release the site last ran (DB_VERSION —
     * stored here from the first request on, and announced when it changes)
     * and which data migrations have actually applied (SCHEMA_VERSION —
     * Migrator's own marker, advanced only inside Migrator::run itself, one
     * completed step at a time).
     *
     * @since 1.0.0
     */
    public function sync_version(): void
    {
        $installed_version = get_option(OptionKeys::DB_VERSION, false);

        // Only the request that really changed the stored value announces it.
        if (
            $installed_version !== ELEMACY_VERSION
            && update_option(OptionKeys::DB_VERSION, ELEMACY_VERSION, true)
            && $installed_version !== false
        ) {
            /**
             * Fires when the stored plugin version changes, with old and new versions.
             *
             * @since 1.0.0
             */
            do_action(Hooks::VERSION_UPDATED_ACTION, (string) $installed_version, ELEMACY_VERSION);
        }

        // Data migrations do not run here. A migration that reasons about a
        // stored identifier asks the registry that owns it what it means, and
        // no registry is populated yet at `plugins_loaded` — they register on
        // `init`. Migrator owns that scheduling.
        $this->migrator->schedule($this->migrator->is_fresh_install());
    }

    /**
     * Seeds the next batch of sites and saves how far it got.
     *
     * @since 1.0.0
     */
    protected function continue_network_seeding(): void
    {
        $offset = (int) get_site_option(self::NETWORK_SEED_OFFSET_OPTION, 0);

        $result = $this->sites->process_batch(
            function (): void {
                $this->seed_site();
            },
            $offset,
            self::NETWORK_SEED_BATCH_SIZE
        );

        if ($result['has_more']) {
            update_site_option(self::NETWORK_SEED_OFFSET_OPTION, $offset + $result['processed']);
        } else {
            delete_site_option(self::NETWORK_SEED_OFFSET_OPTION);
        }
    }

    /**
     * Seeds one site's defaults: module preferences with no recorded choice,
     * so every module follows the default it declares itself (see
     * ModuleManager) and none is frozen at today's answer.
     * `flush_rewrite_rules()` is unreliable inside a switched blog, so
     * network paths drop the `rewrite_rules` option instead — that site
     * regenerates them (with the library CPT registered) on its next request.
     *
     * @since 1.0.0
     */
    protected function seed_site(bool $flush_now = false): void
    {
        add_option(OptionKeys::ACTIVE_MODULES, []);

        if ($flush_now) {
            LibraryPostType::register_post_type();
            flush_rewrite_rules(false);
        } else {
            delete_option('rewrite_rules');
        }
    }
}
