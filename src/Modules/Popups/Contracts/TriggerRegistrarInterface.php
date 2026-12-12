<?php

namespace Elemacy\Modules\Popups\Contracts;

defined('ABSPATH') || exit;

/**
 * Handed to {@see \Elemacy\Core\Hooks::POPUP_TRIGGERS_REGISTER_ACTION}
 * listeners. A working trigger replaces a locked placeholder of the same name.
 * Any other name clash is refused with a developer notice, never an exception:
 * the trigger already registered stays.
 *
 * @since 1.0.0
 */
interface TriggerRegistrarInterface
{
    /**
     * Adds a popup trigger to the registry and returns the registrar.
     *
     * @since 1.0.0
     */
    public function register(TriggerInterface $trigger): self;
}
