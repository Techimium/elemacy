<?php

namespace Elemacy\Widgets\NavMenu;

defined('ABSPATH') || exit;

use Elemacy\Widgets\BaseWidget;
use Elemacy\Widgets\NavMenu\Controls\DropdownStyleSection;
use Elemacy\Widgets\NavMenu\Controls\LayoutSection;
use Elemacy\Widgets\NavMenu\Controls\MainMenuStyleSection;
use Elemacy\Widgets\NavMenu\Controls\ToggleStyleSection;

/**
 * A WordPress menu with the controls, responsive dropdown and look of the
 * Elementor Pro Nav Menu, requiring only Elementor. Control IDs match the
 * reference widget's, so builders find the same panel and Paste Style works
 * between the two; everything that reaches the page is Elemacy's own.
 *
 * @since 1.0.0
 */
class NavMenu extends BaseWidget
{
    /**
     * Layout value for a horizontal menu.
     *
     * @since 1.0.0
     */
    public const LAYOUT_HORIZONTAL = 'horizontal';
    /**
     * Layout value for a vertical menu.
     *
     * @since 1.0.0
     */
    public const LAYOUT_VERTICAL = 'vertical';
    /**
     * Layout value for a menu shown only as a dropdown.
     *
     * @since 1.0.0
     */
    public const LAYOUT_DROPDOWN = 'dropdown';

    /**
     * Breakpoint value that never collapses the menu.
     *
     * @since 1.0.0
     */
    public const BREAKPOINT_NONE = 'none';
    /**
     * Toggle value that shows a hamburger button.
     *
     * @since 1.0.0
     */
    public const TOGGLE_BURGER = 'burger';

    /**
     * The Animation control that belongs to each pointer.
     *
     * @since 1.0.0
     */
    public const POINTER_ANIMATIONS = [
        'underline'   => 'animation_line',
        'overline'    => 'animation_line',
        'double-line' => 'animation_line',
        'framed'      => 'animation_framed',
        'background'  => 'animation_background',
        'text'        => 'animation_text',
    ];

    /**
     * Returns the Nav Menu widget's name.
     *
     * @since 1.0.0
     */
    public function get_name(): string
    {
        return 'elemacy-nav-menu';
    }

    /**
     * Returns the Nav Menu widget's title.
     *
     * @since 1.0.0
     */
    public function get_title(): string
    {
        return esc_html__('Elemacy Nav Menu', 'elemacy');
    }

    /**
     * Returns the Nav Menu widget's icon class.
     *
     * @since 1.0.0
     */
    public function get_icon(): string
    {
        return 'eicon-nav-menu';
    }

    /**
     * Returns the Nav Menu widget's search keywords.
     *
     * @since 1.0.0
     */
    public function get_keywords(): array
    {
        return ['menu', 'nav', 'button', 'nav menu'];
    }

    /**
     * Returns the script handles the Nav Menu widget needs.
     *
     * @since 1.0.0
     */
    public function get_script_depends(): array
    {
        return ['elemacy-nav-menu'];
    }

    /**
     * Returns the style handles the Nav Menu widget needs.
     *
     * @since 1.0.0
     */
    public function get_style_depends(): array
    {
        return ['elemacy-nav-menu'];
    }

    /**
     * Registers the Nav Menu widget's content and style sections.
     *
     * @since 1.0.0
     */
    protected function register_controls(): void
    {
        LayoutSection::register($this);
        MainMenuStyleSection::register($this);
        DropdownStyleSection::register($this);
        ToggleStyleSection::register($this);
    }

    /**
     * Renders the Nav Menu widget.
     *
     * @since 1.0.0
     */
    protected function render(): void
    {
        (new MenuRenderer($this, $this->get_active_settings()))->render();
    }

    /**
     * Outputs nothing, so no menu markup is saved as plain post content.
     *
     * @since 1.0.0
     */
    public function render_plain_content()
    {
    }

    /**
     * Menus are exported by term ID, which the import maps back to the imported menu.
     *
     * @since 1.0.0
     */
    public function on_export($element)
    {
        $menu = wp_get_nav_menu_object($element['settings']['menu'] ?? '');

        if (!$menu instanceof \WP_Term) {
            unset($element['settings']['menu']);

            return $element;
        }

        $element['settings']['menu_id'] = $menu->term_id;

        return $element;
    }

    /**
     * An imported menu may get a new slug (for example "-duplicate" when the
     * site already has the slug), so the widget follows the menu's new term ID.
     *
     * @since 1.0.0
     */
    public static function on_import_update_dynamic_content(array $config, array $data, $controls = null): array
    {
        $old_menu_id = $config['settings']['menu_id'] ?? 0;

        if (empty($old_menu_id)) {
            return $config;
        }

        $new_menu = wp_get_nav_menu_object($data['term_ids'][$old_menu_id] ?? 0);

        if ($new_menu instanceof \WP_Term) {
            $config['settings']['menu'] = $new_menu->slug;
        }

        unset($config['settings']['menu_id']);

        return $config;
    }
}
