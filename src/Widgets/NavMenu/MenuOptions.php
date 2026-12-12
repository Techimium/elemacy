<?php

namespace Elemacy\Widgets\NavMenu;

defined('ABSPATH') || exit;

/**
 * The site's WordPress menus, as the Menu control lists them.
 *
 * @since 1.0.0
 */
final class MenuOptions
{
    /**
     * Returns the site's menu names, keyed by slug.
     *
     * @since 1.0.0
     *
     * @return array<string, string> Menu name by slug, in WordPress's order.
     */
    public static function all(): array
    {
        $options = [];

        foreach (wp_get_nav_menus() as $menu) {
            $options[$menu->slug] = $menu->name;
        }

        return $options;
    }
}
