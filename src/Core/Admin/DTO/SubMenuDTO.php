<?php

namespace Elemacy\Core\Admin\DTO;

defined('ABSPATH') || exit;

use Elemacy\Http\DTO\DTO;

/**
 * Holds the settings of a submenu page under an admin menu.
 *
 * @since 1.0.0
 */
class SubMenuDTO extends DTO
{
    /**
     * Slug of the menu this submenu belongs to.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $parent_slug = 'elemacy';

    /**
     * Title shown in the browser tab for the submenu page.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $page_title;

    /**
     * Label of the submenu item in the admin sidebar.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $menu_title;

    /**
     * Capability a user needs to see and open the submenu page.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $capability = 'manage_options';

    /**
     * Slug that identifies the submenu page in the admin URL.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $menu_slug;

    /**
     * Function that prints the page content, or null if there is none.
     *
     * @since 1.0.0
     *
     * @var callable|null
     */
    public $callback = null;

    /**
     * Icon URL of the submenu item, empty by default.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $icon_url = '';

    /**
     * Order of the item within its menu, or null for no preference.
     *
     * @since 1.0.0
     *
     * @var int|null
     */
    public $position = null;

    /**
     * Outside address the item links to instead of an admin page.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $external_url = '';
}
