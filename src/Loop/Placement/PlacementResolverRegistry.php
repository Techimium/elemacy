<?php

namespace Elemacy\Loop\Placement;

defined('ABSPATH') || exit;

use Elemacy\Loop\Contracts\PlacementResolverInterface;
use Elemacy\Loop\Contracts\PlacementResolverRegistrarInterface;

/**
 * Contributed placement resolvers, tried in registration order.
 *
 * @since 1.0.0
 */
final class PlacementResolverRegistry implements PlacementResolverRegistrarInterface
{
    /**
     * Shared registry instance.
     *
     * @since 1.0.0
     *
     * @var self|null
     */
    private static ?self $instance = null;

    /**
     * Placement resolvers keyed by type, in registration order.
     *
     * @since 1.0.0
     *
     * @var array<string, PlacementResolverInterface>
     */
    private array $resolvers = [];

    /**
     * Returns the shared registry instance.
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
     * Adds a placement resolver, replacing any with the same key.
     *
     * @since 1.0.0
     */
    public function register(PlacementResolverInterface $resolver): void
    {
        $this->resolvers[$resolver->get_key()] = $resolver;
    }

    /**
     * Returns the registered placement resolvers, keyed by type.
     *
     * @since 1.0.0
     *
     * @return array<string, PlacementResolverInterface>
     */
    public function all(): array
    {
        return $this->resolvers;
    }

    /**
     * The first matching contributed placement, with the request's host facts
     * (HostFacts: `post_id`, `term_id`) merged in. Those two names belong to
     * this registry, so a resolver can neither omit nor redefine them.
     *
     * @since 1.0.0
     *
     * @param int $owner_id Owner document already passing PublicRenderPolicy::assert_owner().
     * @return array{type: string, facts: array}|null
     */
    public function resolve_current(int $owner_id): ?array
    {
        foreach ($this->resolvers as $key => $resolver) {
            $facts = $resolver->resolve($owner_id);
            if (null !== $facts) {
                foreach (HostFacts::NAMES as $name) {
                    unset($facts[$name]);
                }

                return [
                    'type' => $key,
                    'facts' => $facts + HostFacts::current(),
                ];
            }
        }

        return null;
    }
}
