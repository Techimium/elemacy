<?php

namespace Elemacy\Modules\Popups\Services;

defined('ABSPATH') || exit;

use Elemacy\Core\Capabilities\FeatureAvailability;
use Elemacy\Core\Capabilities\RegistryIdentifierGuard;
use Elemacy\Modules\Popups\Contracts\RuleInterface;
use Elemacy\Modules\Popups\Contracts\RuleRegistrarInterface;

/**
 * Registry of popup display rules.
 *
 * @since 1.0.0
 */
class RuleManager implements RuleRegistrarInterface
{
    /**
     * Shared instance of the rule registry.
     *
     * @since 1.0.0
     *
     * @var self|null
     */
    protected static ?self $instance = null;

    /**
     * Registered rules keyed by name.
     *
     * @since 1.0.0
     *
     * @var RuleInterface[]
     */
    protected array $rules = [];

    /**
     * Returns the shared rule registry, creating it on first use.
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
     * Adds a rule unless the registry guard rejects its name.
     *
     * @since 1.0.0
     */
    public function register(RuleInterface $rule): self
    {
        $name = $rule->get_name();

        if (RegistryIdentifierGuard::accepts('Popup rule', $name, $this->rules[$name] ?? null, $rule)) {
            $this->rules[$name] = $rule;
        }

        return $this;
    }

    /**
     * Returns the rule with the given name, or null if it is not registered.
     *
     * @since 1.0.0
     */
    public function get(string $name): ?RuleInterface
    {
        return $this->rules[$name] ?? null;
    }

    /**
     * Whether a stored rule identifier can actually run right now, whether it
     * is enforced server-side or purely by the client engine: an unavailable
     * rule (unregistered, or only a non-functional Pro placeholder) cannot be
     * relied on by either side to gate the popup, so neither treats it as
     * satisfied.
     *
     * @since 1.0.0
     */
    public function get_availability(string $name): FeatureAvailability
    {
        $rule = $this->get($name);

        if (!$rule) {
            return FeatureAvailability::unknown_identifier($name);
        }

        if ($rule->is_placeholder()) {
            return FeatureAvailability::inactive_extension($name);
        }

        return FeatureAvailability::available();
    }

    /**
     * Returns all registered rules keyed by name.
     *
     * @since 1.0.0
     *
     * @return RuleInterface[]
     */
    public function get_all(): array
    {
        return $this->rules;
    }
}
