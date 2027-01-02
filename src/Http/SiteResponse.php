<?php

namespace Elemacy\Http;

defined('ABSPATH') || exit;

/**
 * Site Response Class
 *
 * @since 1.0.0
 */
class SiteResponse
{
    /**
     * Stores the single shared response object.
     *
     * @since 1.0.0
     *
     * @var static
     */
    protected static $instance;

    /**
     * Get the singleton instance of the SiteResponse class.
     *
     * @since 1.0.0
     *
     * @return SiteResponse
     */
    public static function instance()
    {
        if (is_null(static::$instance)) {
            static::$instance = new static();
        }

        return static::$instance;
    }
    /**
     * Send a JSON success response
     *
     * @since 1.0.0
     *
     * @param array $data Response data.
     * @param int   $status_code HTTP status code.
     * @return void
     */
    public function json($data = [], $status_code = 200)
    {
        wp_send_json_success($data, $status_code);
    }

    /**
     * Send a JSON error response
     *
     * @since 1.0.0
     *
     * @param array $data Error data.
     * @param int   $status_code HTTP status code.
     * @return void
     */
    public function json_error($data = [], $status_code = 400)
    {
        wp_send_json_error($data, $status_code);
    }
}
