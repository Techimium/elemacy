<?php

namespace Elemacy\Core\Contracts;

defined('ABSPATH') || exit;

/**
 * Whether a feature module is active on the current site.
 *
 * @since 1.0.0
 */
interface ModuleStatusInterface
{
    /**
     * Checks whether the module with the given slug is active.
     *
     * @since 1.0.0
     */
    public function is_active(string $name): bool;
}
