<?php

namespace Elemacy\Modules\Popups\Contracts;

defined('ABSPATH') || exit;

/**
 * Handed to {@see \Elemacy\Core\Hooks::POPUP_RULES_REGISTER_ACTION} listeners.
 * A working rule replaces a locked placeholder of the same name. Any other
 * name clash is refused with a developer notice, never an exception: the rule
 * already registered stays.
 *
 * @since 1.0.0
 */
interface RuleRegistrarInterface
{
    /**
     * Adds a popup display rule to the registry and returns the registrar.
     *
     * @since 1.0.0
     */
    public function register(RuleInterface $rule): self;
}
