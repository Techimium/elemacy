<?php

namespace Elemacy\Conditions;

defined('ABSPATH') || exit;

use Elemacy\Conditions\Contracts\ConditionInterface;
use Elemacy\Conditions\Contracts\ConditionRegistrarInterface;
use Elemacy\Core\Capabilities\FeatureAvailability;
use Elemacy\Core\Capabilities\RegistryIdentifierGuard;

/**
 * Registry of all display conditions, keyed by identifier.
 *
 * @since 1.0.0
 */
class ConditionManager implements ConditionRegistrarInterface
{
    /**
     * Stores the shared instance of the registry.
     *
     * @since 1.0.0
     *
     * @var self|null
     */
    protected static ?self $instance = null;

    /**
     * Stores the registered conditions, keyed by identifier.
     *
     * @since 1.0.0
     *
     * @var ConditionInterface[]
     */
    protected array $conditions = [];

    /**
     * Returns the shared registry, creating it on first use.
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
     * Adds a condition unless its identifier is invalid or already taken.
     *
     * @since 1.0.0
     */
    public function register(ConditionInterface $condition): self
    {
        $name = $condition->get_name();

        if (RegistryIdentifierGuard::accepts('Condition', $name, $this->conditions[$name] ?? null, $condition)) {
            $this->conditions[$name] = $condition;
        }

        return $this;
    }

    /**
     * Returns the condition with the given identifier, or null.
     *
     * @since 1.0.0
     */
    public function get(string $name): ?ConditionInterface
    {
        return $this->conditions[$name] ?? null;
    }

    /**
     * Whether a stored condition identifier can actually run right now,
     * distinguishing an unregistered identifier (e.g. an extension that
     * used to provide it is gone) from one that only resolves to a
     * non-functional Pro placeholder (e.g. the extension is present but
     * inactive) from a real, available condition.
     *
     * @since 1.0.0
     */
    public function get_availability(string $name): FeatureAvailability
    {
        $condition = $this->get($name);

        if (!$condition) {
            return FeatureAvailability::unknown_identifier($name);
        }

        if ($condition->is_placeholder()) {
            return FeatureAvailability::inactive_extension($name);
        }

        return FeatureAvailability::available();
    }

    /**
     * Returns all registered conditions, keyed by identifier.
     *
     * @since 1.0.0
     *
     * @return ConditionInterface[]
     */
    public function get_all(): array
    {
        return $this->conditions;
    }

    /**
     * Returns conditions grouped by their type.
     *
     * @since 1.0.0
     *
     * @return array<string, ConditionInterface[]>
     */
    public function get_grouped(): array
    {
        $groups = [];

        foreach ($this->conditions as $condition) {
            $groups[$condition->get_type()][] = $condition;
        }

        return $groups;
    }
}
