<?php

namespace Elemacy\Core\Admin\Controllers;

defined('ABSPATH') || exit;

use Elemacy\Core\Elemacy;
use Elemacy\Http\Exceptions\HttpException;
use Elemacy\Http\Request;
use Elemacy\Http\Response;

/**
 * REST controller that lists the modules and turns them on or off.
 *
 * @since 1.0.0
 */
class ModuleController
{
    /**
     * Lists every registered module and its active/placeholder/headless state.
     *
     * @since 1.0.0
     *
     * @return Response
     */
    public function index()
    {
        $module_manager = Elemacy::get_instance()->get_module_manager();

        return Response::create()->json([
            'data' => $module_manager->to_array(),
            'message' => esc_html__('Modules fetched successfully', 'elemacy'),
        ]);
    }

    /**
     * Enables or disables a module.
     *
     * @since 1.0.0
     *
     * @param Request $request The incoming REST request; expects an `action` param of `enable`/`disable`.
     * @param string  $name    The module slug to toggle.
     * @return Response
     * @throws HttpException If the module is a Pro placeholder, or `action` isn't `enable`/`disable`.
     */
    public function toggle(Request $request, $name)
    {
        $action = $request->get_string('action');
        $module_manager = Elemacy::get_instance()->get_module_manager();
        $module = $module_manager->get_module($name);

        if ($module && $module->is_placeholder()) {
            throw new HttpException(
                esc_html__('This module is not available yet.', 'elemacy'),
                Response::FORBIDDEN // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- HTTP status code, not output.
            );
        }

        if ($action === 'enable') {
            $module_manager->enable_module($name);
        } elseif ($action === 'disable') {
            $module_manager->disable_module($name);
        } else {
            throw new HttpException(
                esc_html__('Invalid action.', 'elemacy'),
                Response::BAD_REQUEST // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- HTTP status code, not output.
            );
        }

        return Response::create()->json([
            'message' => esc_html__('Module toggled successfully', 'elemacy'),
        ]);
    }
}
