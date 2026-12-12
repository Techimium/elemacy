<?php

namespace Elemacy\Modules\Popups\Services;

defined('ABSPATH') || exit;

use Elemacy\Core\Capabilities\FeatureAvailability;
use Elemacy\Core\Capabilities\RegistryIdentifierGuard;
use Elemacy\Modules\Popups\Contracts\TriggerInterface;
use Elemacy\Modules\Popups\Contracts\TriggerRegistrarInterface;

/**
 * Registry of popup triggers.
 *
 * @since 1.0.0
 */
class TriggerManager implements TriggerRegistrarInterface
{
    /**
     * Shared instance of the trigger registry.
     *
     * @since 1.0.0
     *
     * @var self|null
     */
    protected static ?self $instance = null;

    /**
     * Registered triggers keyed by name.
     *
     * @since 1.0.0
     *
     * @var TriggerInterface[]
     */
    protected array $triggers = [];

    /**
     * Returns the shared trigger registry, creating it on first use.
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
     * Adds a trigger unless the registry guard rejects its name.
     *
     * @since 1.0.0
     */
    public function register(TriggerInterface $trigger): self
    {
        $name = $trigger->get_name();

        if (RegistryIdentifierGuard::accepts('Popup trigger', $name, $this->triggers[$name] ?? null, $trigger)) {
            $this->triggers[$name] = $trigger;
        }

        return $this;
    }

    /**
     * Returns the trigger with the given name, or null if it is not registered.
     *
     * @since 1.0.0
     */
    public function get(string $name): ?TriggerInterface
    {
        return $this->triggers[$name] ?? null;
    }

    /**
     * Whether a stored trigger identifier can actually fire right now: an
     * unavailable trigger (unregistered, or only a non-functional placeholder
     * stand-in) has no real client handler, so it must not be shipped to the
     * browser as though it were a live way to open the popup.
     *
     * @since 1.0.0
     */
    public function get_availability(string $name): FeatureAvailability
    {
        $trigger = $this->get($name);

        if (!$trigger) {
            return FeatureAvailability::unknown_identifier($name);
        }

        if ($trigger->is_placeholder()) {
            return FeatureAvailability::inactive_extension($name);
        }

        return FeatureAvailability::available();
    }

    /**
     * Returns all registered triggers keyed by name.
     *
     * @since 1.0.0
     *
     * @return TriggerInterface[]
     */
    public function get_all(): array
    {
        return $this->triggers;
    }
}
