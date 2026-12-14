<?php

namespace Elemacy\Elementor\Contracts;

defined('ABSPATH') || exit;

/**
 * Handed to {@see \Elemacy\Core\Hooks::QUERY_RESOLVERS_REGISTER_ACTION}
 * listeners. Adds a live-search picker kind.
 *
 * @since 1.0.0
 */
interface QueryResolverRegistrarInterface
{
    /**
     * The first resolver registered for a key keeps it; a second one is
     * refused with a developer notice, never an exception.
     *
     * @since 1.0.0
     */
    public function register(QueryResolverInterface $resolver): void;
}
