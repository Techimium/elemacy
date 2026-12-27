<?php

namespace Elemacy\Widgets;

defined('ABSPATH') || exit;

use Elemacy\Core\Admin\AdminMenu;
use Elemacy\Core\Admin\DTO\SubMenuDTO;
use Elemacy\Widgets\Services\EditorAssets;
use Elemacy\Widgets\Services\FrontendAssets;
use Elemacy\Widgets\Services\WidgetSettings;

/**
 * The always-on widget platform: registers every available widget with
 * Elementor, the Elemacy widget category, the general widgets' assets and the
 * Widgets screen.
 *
 * @since 1.0.0
 */
class WidgetsBootstrap
{
    /**
     * Whether the hooks have already been attached.
     *
     * @since 1.0.0
     *
     * @var bool
     */
    protected bool $hooked = false;

    /**
     * Registry that registers widgets with Elementor.
     *
     * @since 1.0.0
     *
     * @var WidgetRegistry
     */
    private WidgetRegistry $registry;

    /**
     * Stores the widget registry.
     *
     * @since 1.0.0
     */
    public function __construct(WidgetRegistry $registry)
    {
        $this->registry = $registry;
    }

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

        add_action('elementor/widgets/register', [$this->registry, 'register_with_elementor']);
        add_action('elementor/elements/categories_registered', [$this->registry, 'register_category']);
        new FrontendAssets();
        new EditorAssets();
        // After the modules' own pages (registered on init at 10), labels translated.
        add_action('init', [$this, 'add_menu'], 11);

        // Late, after the theme has declared what it supports.
        if (did_action('after_setup_theme')) {
            $this->support_menus_on_block_themes();
        } else {
            add_action('after_setup_theme', [$this, 'support_menus_on_block_themes'], 100);
        }
    }

    /**
     * Turns on WordPress's Menus screen for a block theme while the Nav Menu
     * widget is on. Block themes declare no menu support, so WordPress hides
     * Appearance > Menus and the widget would have no menu to show.
     *
     * @since 1.0.0
     */
    public function support_menus_on_block_themes(): void
    {
        if (!function_exists('wp_is_block_theme') || !wp_is_block_theme() || current_theme_supports('menus')) {
            return;
        }

        if (!(new WidgetSettings())->is_enabled('elemacy-nav-menu')) {
            return;
        }

        add_theme_support('menus');
    }

    /**
     * Adds the Widgets submenu to the Elemacy admin menu.
     *
     * @since 1.0.0
     */
    public function add_menu(): void
    {
        $submenu_dto = new SubMenuDTO();
        $submenu_dto->page_title = __('Widgets', 'elemacy');
        $submenu_dto->menu_title = __('Widgets', 'elemacy');
        $submenu_dto->menu_slug = 'widgets';
        AdminMenu::add_submenu($submenu_dto);
    }
}
