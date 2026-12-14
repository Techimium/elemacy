<?php

namespace Elemacy\Core\Admin\DTO;

defined('ABSPATH') || exit;

use Elemacy\Http\DTO\DTO;

/**
 * Holds the settings of a top-level admin menu page.
 *
 * @since 1.0.0
 */
class MenuDTO extends DTO
{
    /**
     * Title shown in the browser tab for the menu page.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $page_title;

    /**
     * Label of the menu item in the admin sidebar.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $menu_title;

    /**
     * Capability a user needs to see and open the menu page.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $capability = 'manage_options';

    /**
     * Slug that identifies the menu page in the admin URL.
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
     * Icon of the menu item, as a URL or data URI.
     *
     * @since 1.0.0
     *
     * @var string
     */
    public $icon_url = '';

    /**
     * Order of the item in the admin menu, or null for no preference.
     *
     * @since 1.0.0
     *
     * @var int|null
     */
    public $position = null;
}
