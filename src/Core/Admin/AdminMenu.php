<?php

namespace Elemacy\Core\Admin;

defined('ABSPATH') || exit;

use Elemacy\Core\Admin\DTO\MenuDTO;
use Elemacy\Core\Admin\DTO\SubMenuDTO;

/**
 * Collects the plugin's admin menu entries and adds them to WordPress.
 *
 * @since 1.0.0
 */
class AdminMenu
{
    /**
     * Stores the top-level menu entries waiting to be added.
     *
     * @since 1.0.0
     *
     * @var static
     */
    protected static $menus = [];
    /**
     * Stores the submenu entries waiting to be added.
     *
     * @since 1.0.0
     *
     * @var static
     */
    protected static $submenus = [];

    /**
     * Queues a top-level admin menu entry.
     *
     * @since 1.0.0
     */
    public static function add_menu(MenuDTO $menu_dto)
    {
        static::$menus[] = $menu_dto;
    }

    /**
     * Queues an admin submenu entry.
     *
     * @since 1.0.0
     */
    public static function add_submenu(SubMenuDTO $submenu_dto)
    {
        static::$submenus[] = $submenu_dto;
    }

    /**
     * Adds the queued menus and submenus to the WordPress admin.
     *
     * @since 1.0.0
     */
    public static function register()
    {
        foreach (static::$menus as $menu) {
            add_menu_page(
                $menu->page_title,
                $menu->menu_title,
                $menu->capability,
                $menu->menu_slug,
                $menu->callback ? $menu->callback : static::render(),
                $menu->icon_url,
                $menu->position
            );
        }

        foreach (static::sorted_submenus() as $submenu) {
            $slug = $submenu->external_url
                ? $submenu->external_url
                : $submenu->parent_slug . '#' . $submenu->menu_slug;

            add_submenu_page(
                $submenu->parent_slug,
                $submenu->page_title,
                $submenu->menu_title,
                $submenu->capability,
                $slug,
                $submenu->external_url ? null : ($submenu->callback ? $submenu->callback : static::render()),
                $submenu->position
            );
        }

        foreach (static::$menus as $menu) {
            remove_submenu_page($menu->menu_slug, $menu->menu_slug);
        }
    }

    /**
     * Returns the submenus ordered by position, keeping their order on ties.
     *
     * @since 1.0.0
     */
    protected static function sorted_submenus(): array
    {
        $default_position = 100;
        $decorated = [];
        foreach (static::$submenus as $index => $submenu) {
            $position = $submenu->position === null ? $default_position : $submenu->position;
            $decorated[] = [$position, $index, $submenu];
        }

        usort($decorated, function ($a, $b) {
            return $a[0] === $b[0] ? $a[1] <=> $b[1] : $a[0] <=> $b[0];
        });

        return array_column($decorated, 2);
    }

    /**
     * Returns the callback that prints the admin app's root element.
     *
     * @since 1.0.0
     */
    protected static function render()
    {
        return function () {
            echo '<div id="elemacy_root"></div>';
        };
    }
}
