<?php

namespace Elemacy\Http;

use Elemacy\Http\Exceptions\HttpException;
use Elemacy\Http\Exceptions\ValidationException;

defined('ABSPATH') || exit;

use Throwable;
use Elemacy\Core\Container;

/**
 * Registers the plugin's admin-ajax actions and runs their controllers.
 *
 * @since 1.0.0
 */
class AjaxRouter
{
    /**
     * Access policy for actions open to guests and logged-in users.
     *
     * @since 1.0.0
     */
    public const USER_PUBLIC = 'public';

    /**
     * All registered ajax routes/actions.
     *
     * @since 1.0.0
     *
     * @var array
     */
    protected static $routes = [];

    /**
     * Ajax action.
     *
     * @since 1.0.0
     *
     * @var string
     */
    protected $action;

    /**
     * Controller and method to call.
     *
     * @since 1.0.0
     *
     * @var array
     */
    protected $callback;

    /**
     * User type for the ajax request
     *
     * @since 1.0.0
     *
     * @var string|null
     */
    protected $user_type = null;

    /**
     * Bootstraps the ajax router: wires every registered route to
     * `wp_ajax_*`/`wp_ajax_nopriv_*`.
     *
     * @since 1.0.0
     *
     * @return void
     * @throws Throwable If a route's callback is malformed or its controller/method doesn't exist.
     */
    public static function register()
    {
        foreach (static::$routes as $route) {
            if ($route->user_type === null) {
                _doing_it_wrong(__METHOD__, esc_html__('AJAX actions require an explicit access policy.', 'elemacy'), '1.0.0');
                continue;
            }

            $callback = function () use ($route) {
                try {
                    if (count($route->callback) !== 2 || !is_string($route->callback[0]) || !is_string($route->callback[1])) {
                        throw new \InvalidArgumentException('Invalid AJAX controller callback.');
                    }
                    $controller = Container::instance()->make($route->callback[0]);
                    return $controller->{$route->callback[1]}(static::get_request_instance());
                } catch (Throwable $error) {
                    return static::send_error_response($error);
                }
            };

            add_action('wp_ajax_nopriv_' . $route->action, $callback);
            add_action('wp_ajax_' . $route->action, $callback);
        }
    }

    /**
     * Registers an ajax route/action.
     *
     * @since 1.0.0
     *
     * @param string $action   The `admin-ajax.php` action name.
     * @param array  $callback The controller and method, e.g. `[MyController::class, 'index']`.
     * @return static
     */
    public static function add_action($action, $callback)
    {
        $route = new static();
        $route->action = $action;
        $route->callback = $callback;

        static::$routes[] = $route;

        return $route;
    }

    /**
     * Explicit public action, reachable by guests and authenticated users.
     *
     * @since 1.0.0
     */
    public function for_public()
    {
        $this->user_type = static::USER_PUBLIC;
        return $this;
    }

    /**
     * Returns the current SiteRequest instance.
     *
     * @since 1.0.0
     *
     * @return SiteRequest
     */
    protected static function get_request_instance()
    {
        return SiteRequest::instance();
    }

    /**
     * Converts a caught exception into a JSON error response.
     *
     * @since 1.0.0
     *
     * @param Throwable $error The exception raised by the route's callback.
     * @return void
     */
    protected static function send_error_response(Throwable $error)
    {
        if ($error instanceof ValidationException) {
            SiteResponse::instance()->json_error([
                'message' => $error->getMessage(),
                'errors' => $error->get_errors(),
            ], $error->getCode() ? $error->getCode() : 422);

            return;
        }

        // HttpExceptions carry a client-safe, translated message; surface it.
        if ($error instanceof HttpException) {
            SiteResponse::instance()->json_error([
                'message' => $error->getMessage(),
                'errors' => [],
            ], $error->getCode() ? $error->getCode() : Response::INTERNAL_SERVER_ERROR);

            return;
        }

        // Anything else is unexpected — log it and return a generic message
        // rather than leaking the raw exception text.
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('[Elemacy] ' . get_class($error) . ': ' . $error->getMessage()); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
        }

        SiteResponse::instance()->json_error([
            'message' => esc_html__('Something went wrong. Please try again.', 'elemacy'),
            'errors' => [],
        ], Response::INTERNAL_SERVER_ERROR);
    }
}
