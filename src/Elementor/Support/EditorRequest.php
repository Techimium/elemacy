<?php

namespace Elemacy\Elementor\Support;

defined('ABSPATH') || exit;

/**
 * Tells a widget or a data source whether the controls it is registering can
 * reach Elementor's editor panel in this request.
 *
 * Elementor registers a widget's controls whenever the widget is used, on
 * visitor pages and public AJAX too, but only the editor ever shows a
 * control's list of choices. A list that costs a query (every template, a
 * page of posts) is therefore built only when this says so.
 *
 * @since 1.0.0
 */
final class EditorRequest
{
    /**
     * AJAX action name of Elementor's editor requests.
     *
     * @since 1.0.0
     */
    private const ELEMENTOR_AJAX_ACTION = 'elementor_ajax';

    /**
     * True on any request that may hand control definitions to the editor
     * panel: the editor screen, Elementor's own AJAX channel and REST. False
     * on a visitor's page view and on other admin-ajax calls, which is where
     * the public endpoints live.
     *
     * @since 1.0.0
     */
    public static function builds_panel_config(): bool
    {
        if (defined('REST_REQUEST') && REST_REQUEST) {
            return true;
        }

        if (!is_admin()) {
            return false;
        }

        if (!wp_doing_ajax()) {
            return true;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only to tell Elementor's editor channel from the public endpoints; nothing is authorized by it.
        $action = isset($_REQUEST['action']) ? sanitize_key(wp_unslash($_REQUEST['action'])) : '';

        return self::ELEMENTOR_AJAX_ACTION === $action;
    }
}
