<?php

namespace Elemacy\Core\Contracts;

defined('ABSPATH') || exit;

use Elemacy\Core\Admin\DTO\SubMenuDTO;

/**
 * Adds a page under Free's admin menu. Call it before `admin_menu` runs.
 *
 * @since 1.0.0
 */
interface AdminMenuRegistrarInterface
{
    /**
     * Adds the given page to the admin submenu.
     *
     * @since 1.0.0
     */
    public function add_submenu(SubMenuDTO $submenu): void;
}
