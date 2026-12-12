<?php

namespace Elemacy\Loop\Contracts;

defined('ABSPATH') || exit;

/**
 * Handed to {@see \Elemacy\Core\Hooks::LOOP_DATA_SOURCES_REGISTER_ACTION}
 * listeners. A working source replaces a locked placeholder of the same key.
 * Any other key clash is refused with a developer notice, never an exception:
 * the source already registered stays.
 *
 * @since 1.0.0
 */
interface LoopDataSourceRegistrarInterface
{
    /**
     * Adds a loop data source under its key.
     *
     * @since 1.0.0
     */
    public function register(LoopDataSourceInterface $source): self;
}
