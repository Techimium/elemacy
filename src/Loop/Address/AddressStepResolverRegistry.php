<?php

namespace Elemacy\Loop\Address;

defined('ABSPATH') || exit;

use Elemacy\Core\Capabilities\RegistryIdentifierGuard;
use Elemacy\Loop\Contracts\AddressStepResolverInterface;
use Elemacy\Loop\Contracts\AddressStepResolverRegistrarInterface;

/**
 * In-memory registry of the address step resolvers, keyed by step kind.
 * Populated during the Widgets module's init and via
 * Hooks::LOOP_ADDRESS_STEP_RESOLVERS_REGISTER_ACTION; never persisted.
 *
 * @since 1.0.0
 */
final class AddressStepResolverRegistry implements AddressStepResolverRegistrarInterface
{
    /**
     * Stores the single shared registry.
     *
     * @since 1.0.0
     *
     * @var self|null
     */
    private static ?self $instance = null;

    /**
     * Registered resolvers, keyed by step kind.
     *
     * @since 1.0.0
     *
     * @var array<string, AddressStepResolverInterface>
     */
    private array $resolvers = [];

    /**
     * Returns the shared address resolver registry.
     *
     * @since 1.0.0
     */
    public static function instance(): self
    {
        if (null === self::$instance) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Adds a resolver for its step kind unless the kind is refused.
     *
     * @since 1.0.0
     */
    public function register(AddressStepResolverInterface $resolver): self
    {
        $kind = $resolver->get_kind();

        if (RegistryIdentifierGuard::accepts('Loop address step resolver', $kind, $this->resolvers[$kind] ?? null, $resolver)) {
            $this->resolvers[$kind] = $resolver;
        }

        return $this;
    }

    /**
     * Returns the resolver for the kind, or null if there is none.
     *
     * @since 1.0.0
     */
    public function get(string $kind): ?AddressStepResolverInterface
    {
        return AddressStep::OPAQUE === $kind ? null : ($this->resolvers[$kind] ?? null);
    }

    /**
     * Returns all resolvers, keyed by step kind.
     *
     * @since 1.0.0
     *
     * @return array<string, AddressStepResolverInterface>
     */
    public function all(): array
    {
        return $this->resolvers;
    }
}
