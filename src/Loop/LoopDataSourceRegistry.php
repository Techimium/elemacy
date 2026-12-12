<?php

namespace Elemacy\Loop;

defined('ABSPATH') || exit;

use Elemacy\Core\Capabilities\FeatureAvailability;
use Elemacy\Core\Capabilities\RegistryIdentifierGuard;
use Elemacy\Loop\Contracts\LoopDataSourceInterface;
use Elemacy\Loop\Contracts\LoopDataSourceRegistrarInterface;

/**
 * In-memory registry of the loop data sources modules have declared.
 * Populated during the Widgets module's init and via
 * Hooks::LOOP_DATA_SOURCES_REGISTER_ACTION; never persisted. Mirrors
 * TemplateLibrary\TypeRegistry / ThemeBuilder's LocationRegistry.
 *
 * @since 1.0.0
 */
class LoopDataSourceRegistry implements LoopDataSourceRegistrarInterface
{
    /**
     * Shared registry instance.
     *
     * @since 1.0.0
     *
     * @var self|null
     */
    protected static ?self $instance = null;

    /**
     * Registered loop data sources, keyed by source key.
     *
     * @since 1.0.0
     *
     * @var array<string, LoopDataSourceInterface>
     */
    protected array $sources = [];

    /**
     * Returns the shared registry instance.
     *
     * @since 1.0.0
     */
    public static function instance(): self
    {
        if (static::$instance === null) {
            static::$instance = new static();
        }

        return static::$instance;
    }

    /**
     * Adds a data source under its key, unless the registry guard rejects it.
     *
     * @since 1.0.0
     */
    public function register(LoopDataSourceInterface $source): self
    {
        $key = $source->get_key();

        if (RegistryIdentifierGuard::accepts('Loop data source', $key, $this->sources[$key] ?? null, $source)) {
            $this->sources[$key] = $source;
        }

        return $this;
    }

    /**
     * Deliberately substitutes whatever is currently registered under this
     * key, bypassing register()'s duplicate-implementation guard.
     *
     * @since 1.0.0
     */
    public function replace(LoopDataSourceInterface $source): self
    {
        if (RegistryIdentifierGuard::accepts_identifier('Loop data source', $source->get_key())) {
            $this->sources[$source->get_key()] = $source;
        }

        return $this;
    }

    /**
     * Returns the data source registered under a key, or null.
     *
     * @since 1.0.0
     */
    public function get(string $key): ?LoopDataSourceInterface
    {
        return $this->sources[$key] ?? null;
    }

    /**
     * Whether a stored source key is still registered by any module/
     * extension.
     *
     * @since 1.0.0
     */
    public function get_availability(string $key): FeatureAvailability
    {
        return $this->get($key) !== null
            ? FeatureAvailability::available()
            : FeatureAvailability::unknown_identifier($key);
    }

    /**
     * Returns all registered data sources, keyed by source key.
     *
     * @since 1.0.0
     *
     * @return array<string, LoopDataSourceInterface>
     */
    public function all(): array
    {
        return $this->sources;
    }
}
