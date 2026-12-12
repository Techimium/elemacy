<?php

namespace Elemacy\Modules\FormBuilder\Services;

defined('ABSPATH') || exit;

/**
 * A lazily filled set of extensions by key: the loader (built-ins from a
 * config list, then the registration hook) runs on the first lookup, so a
 * request that never renders or submits a form builds none of them. A key is
 * registered once; a second registration is refused with a development
 * diagnostic and the first one stays.
 *
 * @since 1.0.0
 */
abstract class Registry
{
    /**
     * Regular expression a registry key or setting key must match.
     *
     * @since 1.0.0
     */
    public const KEY_PATTERN = '/\A[a-z0-9_-]{1,64}\z/';

    /**
     * Holds the callback that fills the registry, or null once it has run.
     *
     * @since 1.0.0
     *
     * @var callable|null
     */
    private $loader;

    /**
     * Stores the registered items by key.
     *
     * @since 1.0.0
     *
     * @var array<string, object>
     */
    private array $items = [];

    /**
     * Sets up a registry that is filled by the loader on its first lookup.
     *
     * @since 1.0.0
     *
     * @param callable $loader Receives the registry; called once, on the first lookup.
     */
    public function __construct(callable $loader)
    {
        $this->loader = $loader;
    }

    /**
     * Adds an item, refusing an invalid or already registered key.
     *
     * @since 1.0.0
     */
    protected function add(string $key, object $item): bool
    {
        if (1 !== preg_match(self::KEY_PATTERN, $key)) {
            return $this->refuse(sprintf('"%s" is not a valid key: use 1-64 lowercase letters, digits, "_" or "-".', $key));
        }

        if (isset($this->items[$key])) {
            return $this->refuse(sprintf('"%s" is already registered.', $key));
        }

        $this->items[$key] = $item;

        return true;
    }

    /**
     * Returns the item with the given key after loading, or null.
     *
     * @since 1.0.0
     */
    protected function find(string $key): ?object
    {
        $this->load();

        return $this->items[$key] ?? null;
    }

    /**
     * Returns all registered items after loading.
     *
     * @since 1.0.0
     *
     * @return object[] In registration order.
     */
    protected function items(): array
    {
        $this->load();

        return array_values($this->items);
    }

    /**
     * Reports why a registration was refused as incorrect usage and returns false.
     *
     * @since 1.0.0
     */
    protected function refuse(string $reason): bool
    {
        _doing_it_wrong(static::class . '::register', esc_html($reason), '1.0.0');

        return false;
    }

    /**
     * Runs the loader once.
     *
     * @since 1.0.0
     */
    private function load(): void
    {
        if (null === $this->loader) {
            return;
        }

        $loader = $this->loader;
        $this->loader = null;

        $loader($this);
    }
}
