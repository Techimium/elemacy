<?php

namespace Elemacy\Widgets\Services;

defined('ABSPATH') || exit;

use Elemacy\Support\Utils;

/**
 * Each widget's own on/off switch, stored as a `name => bool` map holding only
 * the widgets an administrator has switched; every other widget is on. A
 * module being disabled never rewrites it, so a widget keeps its switch
 * across that module's off and on.
 *
 * @since 1.0.0
 */
class WidgetSettings
{
    /**
     * Checks whether a widget is switched on, which is the default.
     *
     * @since 1.0.0
     */
    public function is_enabled(string $name): bool
    {
        $statuses = $this->statuses();

        return isset($statuses[$name]) ? filter_var($statuses[$name], FILTER_VALIDATE_BOOLEAN) : true;
    }

    /**
     * Saves a widget's on or off switch.
     *
     * @since 1.0.0
     */
    public function set_enabled(string $name, bool $enabled): void
    {
        $statuses = $this->statuses();
        $statuses[$name] = $enabled;

        // Autoload: the status map gates frontend widget registration on every Elementor page.
        update_option(Utils::with_prefix('widgets'), $statuses, true);
    }

    /**
     * Returns the stored widget switches, keyed by widget name.
     *
     * @since 1.0.0
     *
     * @return array<string, mixed>
     */
    private function statuses(): array
    {
        return (array) get_option(Utils::with_prefix('widgets'), []);
    }
}
