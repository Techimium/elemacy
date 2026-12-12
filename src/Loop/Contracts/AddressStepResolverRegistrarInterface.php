<?php

namespace Elemacy\Loop\Contracts;

defined('ABSPATH') || exit;

/**
 * Handed to {@see \Elemacy\Core\Hooks::LOOP_ADDRESS_STEP_RESOLVERS_REGISTER_ACTION}
 * listeners: one resolver per step kind.
 *
 * @since 1.0.0
 */
interface AddressStepResolverRegistrarInterface
{
    /**
     * Adds a resolver for the step kind it reports.
     *
     * @since 1.0.0
     */
    public function register(AddressStepResolverInterface $resolver): self;
}
