<?php

namespace Elemacy\Conditions;

defined('ABSPATH') || exit;

use Elemacy\Conditions\Contracts\ConditionInterface;
use Elemacy\Core\Hooks;
use Elemacy\Support\ConfigList;
use Elemacy\Support\Utils;

/**
 * Registers the display conditions free ships, listed in
 * src/Conditions/Config/conditions.php. The list includes placeholder conditions that elemacy-
 * pro overrides (by name) with real implementations when active.
 *
 * @since 1.0.0
 */
class ConditionsBootstrap
{
    /**
     * Stores whether the WordPress hooks have already been attached.
     *
     * @since 1.0.0
     *
     * @var bool
     */
    protected bool $hooked = false;

    /**
     * Attaches this class's WordPress hooks. Idempotent: a second call does
     * nothing.
     *
     * @since 1.0.0
     */
    public function register_hooks(): void
    {
        if ($this->hooked) {
            return;
        }

        $this->hooked = true;

        add_action('init', [$this, 'register'], 99);
    }

    /**
     * Registers Free's conditions and then lets extensions register theirs.
     *
     * @since 1.0.0
     */
    public function register()
    {
        $manager = ConditionManager::instance();

        foreach (ConfigList::instances(Utils::get_plugin_path('src/Conditions/Config/conditions.php'), ConditionInterface::class) as $condition) {
            $manager->register($condition);
        }

        /**
         * Fires after Free's conditions are registered, so more can be added.
         *
         * @since 1.0.0
         */
        do_action(Hooks::CONDITIONS_REGISTER_ACTION, $manager);
    }
}
