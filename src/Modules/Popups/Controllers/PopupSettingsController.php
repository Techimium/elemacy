<?php

namespace Elemacy\Modules\Popups\Controllers;

defined('ABSPATH') || exit;

use Elemacy\Http\Request;
use Elemacy\Http\Response;
use Elemacy\Modules\Popups\Resources\RuleTypeResource;
use Elemacy\Modules\Popups\Resources\TriggerTypeResource;
use Elemacy\Modules\Popups\Services\PopupManager;
use Elemacy\Modules\Popups\Services\RuleManager;
use Elemacy\Modules\Popups\Services\TriggerManager;

/**
 * Handles the REST requests for popup types, triggers and rules.
 *
 * @since 1.0.0
 */
class PopupSettingsController
{
    /**
     * Returns the available popup types.
     *
     * @since 1.0.0
     */
    public function types(Request $request) // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The router passes every handler the request.
    {
        return Response::create()->json([
            'data' => PopupManager::instance()->get_available_popup_types(),
        ]);
    }

    /**
     * Returns the registered popup trigger types.
     *
     * @since 1.0.0
     */
    public function triggers(Request $request) // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The router passes every handler the request.
    {
        return Response::create()->json([
            'data' => TriggerTypeResource::collection(
                array_values(TriggerManager::instance()->get_all())
            ),
        ]);
    }

    /**
     * Returns the registered popup rule types.
     *
     * @since 1.0.0
     */
    public function rules(Request $request) // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- The router passes every handler the request.
    {
        return Response::create()->json([
            'data' => RuleTypeResource::collection(
                array_values(RuleManager::instance()->get_all())
            ),
        ]);
    }
}
