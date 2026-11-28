<?php

namespace Elemacy\Conditions\Contracts;

defined('ABSPATH') || exit;

/**
 * Handed to {@see \Elemacy\Core\Hooks::CONDITIONS_REGISTER_ACTION} listeners.
 * A working condition replaces a locked placeholder of the same name. Any
 * other name clash is refused with a developer notice, never an exception:
 * the condition already registered stays.
 *
 * @since 1.0.0
 * @api
 */
interface ConditionRegistrarInterface
{
    public function register(ConditionInterface $condition): self;
}
