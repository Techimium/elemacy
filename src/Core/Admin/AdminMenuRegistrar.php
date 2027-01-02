<?php

namespace Elemacy\Core\Admin;

defined('ABSPATH') || exit;

use Elemacy\Core\Contracts\AdminMenuRegistrarInterface;
use Elemacy\Core\Admin\DTO\SubMenuDTO;

/**
 * The published face of AdminMenu's request-wide submenu list.
 *
 * @since 1.0.0
 */
class AdminMenuRegistrar implements AdminMenuRegistrarInterface
{
    /**
     * Queues a submenu entry in the admin menu.
     *
     * @since 1.0.0
     */
    public function add_submenu(SubMenuDTO $submenu): void
    {
        AdminMenu::add_submenu($submenu);
    }
}
