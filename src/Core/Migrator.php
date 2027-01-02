<?php

namespace Elemacy\Core;

defined('ABSPATH') || exit;

use Elemacy\Core\Constants\OptionKeys;
use Elemacy\Core\Migrations\DatabaseLease;

/**
 * Runs ordered data migrations when the plugin is upgraded. See
 * docs/features/caches-and-schema.md.
 *
 * @since 1.0.0
 */
class Migrator
{
    /**
     * Stores the lease held while migrations run.
     *
     * @since 1.0.0
     *
     * @var DatabaseLease|null
     */
    private ?DatabaseLease $lease = null;
    /**
     * Sentinel meaning "no migration has ever run" — the schema-version seed
     * for an existing install that predates OptionKeys::SCHEMA_VERSION, since
     * no migration exists yet for any past release to have already applied.
     *
     * @since 1.0.0
     */
    public const BASELINE_VERSION = '0.0.0';

    /**
     * Seconds the migration lock lasts from the start of each step. While it is held, a second request
     * skips sync() and a later one picks up from the stored marker. A step
     * that outlives it can be run again by another request, so long work must
     * return false and continue in batches. It is also how long a failed step
     * waits before it is retried.
     *
     * @since 1.0.0
     */
    public const LOCK_TTL = 300;

    /**
     * Priority on `init` at which a schema sync runs: after every registry
     * that describes stored data is populated (Core registers library types at
     * priority 20, modules at the default 10), so a migration can ask the
     * registry that owns an identifier what it means instead of re-deriving
     * it. See docs/features/caches-and-schema.md.
     *
     * @since 1.0.0
     */
    public const SYNC_PRIORITY = 30;

    /**
     * Queues this Migrator's sync for the point in the request where every
     * registry it may consult is populated, and returns without running
     * anything itself. Never call sync() inline from a plugin bootstrap: both
     * plugins bootstrap on `plugins_loaded`, where the library-type and
     * document registries are still empty. A step that throws is logged and
     * the request carries on.
     *
     * @since 1.0.0
     */
    public function schedule(bool $is_fresh_install): void
    {
        add_action('init', function () use ($is_fresh_install): void {
            try {
                $this->sync($is_fresh_install);
            } catch (\Throwable $error) {
                error_log( // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- a failed migration must be traceable.
                    sprintf('[Elemacy] Migration failed (%s): %s: %s', $this->option_key(), get_class($error), $error->getMessage())
                );
            }
        }, static::SYNC_PRIORITY);
    }

    /**
     * Whether this Migrator's schema marker was never stored on this site,
     * i.e. its stored data already has the shape of current code and needs no
     * migration.
     *
     * @since 1.0.0
     */
    public function is_fresh_install(): bool
    {
        return get_option($this->option_key(), false) === false;
    }

    /**
     * Returns the migration callbacks keyed by schema version.
     *
     * @since 1.0.0
     *
     * @return array<string, callable> Map of schema version => migration callback.
     *                                 Empty until a release changes stored data.
     */
    protected function migrations(): array
    {
        return [];
    }

    /**
     * The option this Migrator's own schema marker is stored under.
     * Overridden by a subclass that owns an independent versioned-data
     * domain.
     *
     * @since 1.0.0
     */
    protected function option_key(): string
    {
        return OptionKeys::SCHEMA_VERSION;
    }

    /**
     * The database lease this Migrator's own concurrency lock is stored under.
     * Derived from option_key() by default so a subclass overriding only
     * option_key() automatically gets its own independent lock too.
     *
     * @since 1.0.0
     */
    protected function lock_key(): string
    {
        return $this->option_key() . '_lock';
    }

    /**
     * The highest schema version any currently-registered migration
     * introduces — what a fresh install (already shaped like current code,
     * needing no migration at all) seeds its marker to, and what an upgrade
     * targets.
     *
     * @since 1.0.0
     */
    public function latest_version(): string
    {
        $versions = array_keys($this->migrations());

        if (empty($versions)) {
            return self::BASELINE_VERSION;
        }

        usort($versions, 'version_compare');

        return (string) end($versions);
    }

    /**
     * Run every migration introduced after $from_version up to and including
     * $to_version, in ascending version order, stamping the schema version
     * (option_key() — never DB_VERSION/ELEMACY_VERSION) after each one, so a
     * step that throws leaves the marker at the last successfully completed
     * step rather than skipping ahead or crash-looping the finished ones on
     * the next request.
     *
     * @since 1.0.0
     */
    public function run(string $from_version, string $to_version): void
    {
        $migrations = $this->migrations();

        uksort($migrations, static function ($a, $b): int {
            return version_compare((string) $a, (string) $b);
        });

        foreach ($migrations as $version => $migration) {
            $version = (string) $version;

            $introduced_after_installed = version_compare($from_version, $version, '<');
            $within_target_version      = version_compare($version, $to_version, '<=');

            if ($introduced_after_installed && $within_target_version) {
                $result = call_user_func($migration, $from_version, $to_version);

                if ($result === false) {
                    return;
                }

                if ($this->lease) {
                    $this->lease->assert_owned();
                }
                update_option($this->option_key(), $version, true);
                if ($this->lease) {
                    // The next step gets the full lifetime, not what is left of it.
                    $this->lease->renew(self::LOCK_TTL);
                }
            }
        }
    }

    /**
     * Seeds/advances OptionKeys::SCHEMA_VERSION and runs any due migration —
     * the one place that decides "what schema version is this site actually
     * at" so Core\Elemacy's bootstrap does not need to know Migrator's
     * internal seeding rules.
     *
     * @since 1.0.0
     *
     * @param bool $is_fresh_install What is_fresh_install() answered before
     *                               this request stored anything — such a
     *                               site already matches current code and is
     *                               seeded at latest_version(), never run
     *                               through the migrations meant for
     *                               upgrading sites.
     */
    public function sync(bool $is_fresh_install): void
    {
        $schema_version = get_option($this->option_key(), false);

        if ($schema_version === false) {
            // No marker yet. Both plugins pass is_fresh_install(), which is
            // true exactly when the marker is missing, so a site is seeded at
            // latest_version() and runs no migration. BASELINE_VERSION is for
            // a caller that knows the site holds data older than the marker
            // ("nothing has run"). Never inferred from ELEMACY_VERSION.
            $schema_version = $is_fresh_install ? $this->latest_version() : self::BASELINE_VERSION;
            // Autoloaded: sync() reads it on every request.
            add_option($this->option_key(), $schema_version, '', true);
            $schema_version = get_option($this->option_key(), $schema_version);
        }

        $target = $this->latest_version();

        // A downgrade (schema_version > target, an older codebase with fewer
        // registered migrations) runs nothing and leaves the marker exactly
        // where it is — never lowered to match the older code's own ceiling.
        if (version_compare((string) $schema_version, $target, '>=')) {
            return;
        }

        if (!$this->acquire_lock()) {
            return;
        }

        // Not released when a step throws: the lock then expires on its own,
        // so the step is not retried on every request.
        $this->run($this->current_schema_version(), $target);
        $this->release_lock();
    }

    /**
     * Read after claiming the lease without another process's stale option-cache entry.
     *
     * @since 1.0.0
     */
    protected function current_schema_version(): string
    {
        global $wpdb;
        return (string) ($wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $this->option_key())) ?? self::BASELINE_VERSION);
    }

    /**
     * Claims the migration lock and returns whether it succeeded.
     *
     * @since 1.0.0
     */
    protected function acquire_lock(): bool
    {
        $lease = new DatabaseLease($this->lock_key());
        if (!$lease->acquire(self::LOCK_TTL)) {
            return false;
        }
        $this->lease = $lease;
        return true;
    }

    /**
     * Releases the migration lock if this instance holds it.
     *
     * @since 1.0.0
     */
    protected function release_lock(): void
    {
        if ($this->lease) {
            $this->lease->release();
            $this->lease = null;
        }
    }
}
