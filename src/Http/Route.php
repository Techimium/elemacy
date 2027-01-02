<?php

namespace Elemacy\Http;

defined('ABSPATH') || exit;

use Closure;
use Exception;
use Throwable;
use ReflectionMethod;
use ReflectionNamedType;
use WP_Error;
use Elemacy\Http\Exceptions\AuthorizationException;
use Elemacy\Http\Exceptions\HttpException;
use Elemacy\Http\Exceptions\ValidationException;
use Elemacy\Http\Exceptions\InvalidRouteActionException;
use Elemacy\Core\Container;

/**
 * Laravel-style facade over register_rest_route for the `elemacy` REST API.
 * Controllers are resolved through the Container and a controller method's
 * first typed parameter is hydrated from the request. Access is enforced only
 * by attached middleware; a route without middleware is public. See
 * docs/features/transport.md.
 *
 * @since 1.0.0
 */
class Route
{
    /**
     * REST namespace given to routes created from now on.
     *
     * @since 1.0.0
     *
     * @var string
     */
    protected static string $namespace_name = '';

    /**
     * All routes defined so far.
     *
     * @since 1.0.0
     *
     * @var Route[]
     */
    protected static array $routes = [];

    /**
     * REST namespace of this route.
     *
     * @since 1.0.0
     *
     * @var string
     */
    protected string $namespace = '';
    /**
     * HTTP method of this route, in lowercase.
     *
     * @since 1.0.0
     *
     * @var string
     */
    protected string $method = '';
    /**
     * Path of this route, with any placeholders.
     *
     * @since 1.0.0
     *
     * @var string
     */
    protected string $endpoint = '';

    /**
     * Controller class and method that handle the route.
     *
     * @since 1.0.0
     *
     * @var array{0: class-string, 1: string}
     */
    protected array $action = [];
    /**
     * Middleware classes that guard the route.
     *
     * @since 1.0.0
     *
     * @var array
     */
    protected array $middleware = [];

    /**
     * Container used to build controllers and their arguments.
     *
     * @since 1.0.0
     *
     * @var Container
     */
    protected Container $container;

    /**
     * Resolves the shared Container used to auto-wire controllers.
     *
     * @since 1.0.0
     */
    public function __construct()
    {
        $this->container = Container::instance();
        $this->namespace = static::$namespace_name;
    }

    /**
     * Sets the REST namespace shared by every route registered afterward.
     *
     * @since 1.0.0
     *
     * @param string $namespace_name The REST namespace, e.g. `elemacy/v1`.
     * @return void
     */
    public static function set_namespace(string $namespace_name): void
    {
        static::$namespace_name = $namespace_name;
    }

    /**
     * Attaches one or more middleware classes to this route.
     *
     * @since 1.0.0
     *
     * @param string|string[] $middleware Fully-qualified middleware class name(s).
     * @return $this
     */
    public function middleware($middleware)
    {
        $this->middleware = array_merge($this->middleware, (array) $middleware);

        return $this;
    }

    /**
     * Registers a GET route.
     *
     * @since 1.0.0
     *
     * @param string $endpoint The route endpoint, e.g. `/popups/{id}`.
     * @param array  $action   The controller and method, e.g. `[PopupController::class, 'show']`.
     * @return self
     */
    public static function get(string $endpoint, array $action): self
    {
        return static::register_route('get', $endpoint, $action);
    }

    /**
     * Registers a POST route.
     *
     * @since 1.0.0
     *
     * @param string $endpoint The route endpoint.
     * @param array  $action   The controller and method, e.g. `[PopupController::class, 'store']`.
     * @return self
     */
    public static function post(string $endpoint, array $action): self
    {
        return static::register_route('post', $endpoint, $action);
    }

    /**
     * Registers a PUT route.
     *
     * @since 1.0.0
     *
     * @param string $endpoint The route endpoint.
     * @param array  $action   The controller and method, e.g. `[PopupController::class, 'update']`.
     * @return self
     */
    public static function put(string $endpoint, array $action): self
    {
        return static::register_route('put', $endpoint, $action);
    }

    /**
     * Registers a DELETE route.
     *
     * @since 1.0.0
     *
     * @param string $endpoint The route endpoint.
     * @param array  $action   The controller and method, e.g. `[PopupController::class, 'destroy']`.
     * @return self
     */
    public static function delete(string $endpoint, array $action): self
    {
        return static::register_route('delete', $endpoint, $action);
    }

    /**
     * Shared factory behind the public HTTP-verb methods above.
     *
     * @since 1.0.0
     *
     * @param string $method   The HTTP method, lowercase (e.g. `get`).
     * @param string $endpoint The route endpoint.
     * @param array  $action   The controller and method to handle the route.
     * @return self
     */
    protected static function register_route(string $method, string $endpoint, array $action): self
    {
        $route = new static();
        $route->method = $method;
        $route->endpoint = $endpoint;
        $route->action = $action;

        static::$routes[] = $route;

        return $route;
    }

    /**
     * Returns every route registered so far.
     *
     * @since 1.0.0
     *
     * @return Route[]
     */
    public static function get_routes(): array
    {
        return static::$routes;
    }

    /**
     * Registers this route with WordPress.
     *
     * @since 1.0.0
     *
     * @return void
     */
    public function register(): void
    {
        register_rest_route($this->namespace, $this->get_formatted_endpoint(), [
            'methods' => strtoupper($this->method),
            'callback' => $this->resolve_route(),
            'permission_callback' => [$this, 'check_permission'],
        ]);
    }

    /**
     * Runs the middleware pipeline. An AuthorizationException becomes a 403;
     * anything unexpected returns a generic message — never the raw exception
     * text, which can leak internals.
     *
     * @since 1.0.0
     *
     * @param \WP_REST_Request $rest_request The incoming REST request.
     * @return bool|WP_Error True to allow the request, or a WP_Error to deny it.
     */
    public function check_permission($rest_request)
    {
        try {
            $request = Request::from_wp_rest_request($rest_request);
            $pipeline = array_reduce(
                array_reverse($this->middleware),
                function ($next, $middleware) {
                    return function ($request) use ($next, $middleware) {
                        return (new $middleware())->handle($request, $next);
                    };
                },
                static function () {
                    return true;
                }
            );

            return $pipeline($request);
        } catch (AuthorizationException $exception) {
            return new WP_Error('rest_forbidden', ApiExceptionHandler::plain_message($exception), ['status' => Response::FORBIDDEN]);
        } catch (ValidationException $exception) {
            return new WP_Error('rest_invalid_request', ApiExceptionHandler::plain_message($exception), [
                'status' => Response::UNPROCESSABLE_ENTITY,
                'errors' => $exception->get_errors(),
            ]);
        } catch (HttpException $exception) {
            $status = (int) $exception->getCode();
            return new WP_Error('rest_request_rejected', ApiExceptionHandler::plain_message($exception), ['status' => $status >= 400 && $status <= 599 ? $status : Response::INTERNAL_SERVER_ERROR]);
        } catch (Throwable $exception) {
            return new WP_Error('rest_error', __('Something went wrong. Please try again.', 'elemacy'), ['status' => Response::INTERNAL_SERVER_ERROR]);
        }
    }

    /**
     * Converts `{param}` placeholders into the regex syntax register_rest_route() expects.
     *
     * @since 1.0.0
     *
     * @return string The formatted endpoint pattern.
     */
    protected function get_formatted_endpoint(): string
    {
        return (string) preg_replace('/\{(\w+)\}/', '(?P<$1>[^/]+)', $this->endpoint);
    }

    /**
     * Builds the controller method's arguments: the first typed parameter is
     * hydrated from the request (a typed Request subclass validates), the rest
     * are resolved from the container or the raw request params.
     *
     * @since 1.0.0
     *
     * @param object           $controller   The resolved controller instance.
     * @param string           $method       The controller method being called.
     * @param \WP_REST_Request $rest_request The incoming REST request.
     * @return mixed[] The arguments to pass to the controller method, in order.
     * @throws Exception If a parameter has a built-in type with no request param to match it.
     */
    protected function resolve_dependencies($controller, string $method, $rest_request): array
    {
        $reflector = new ReflectionMethod($controller, $method);
        $parameters = $reflector->getParameters();

        if (count($parameters) === 0) {
            return [];
        }

        $type = array_shift($parameters)->getType();
        $request_class = ($type instanceof ReflectionNamedType) ? $type->getName() : Request::class;

        $dependencies = [];

        if ($request_class === Request::class || is_subclass_of($request_class, Request::class)) {
            $request = $request_class::from_wp_rest_request($rest_request);
            $request->clean();
            $dependencies[] = $request;
        }

        foreach ($parameters as $parameter) {
            $type = $parameter->getType();

            if (!is_null($type) && $type->isBuiltin()) {
                /* translators: %s: Parameter name */
                throw new Exception(sprintf(esc_html__('Parameter %s must not be a built-in type.', 'elemacy'), esc_html($parameter->getName())));
            }

            $dependencies[] = $type
                ? $this->container->make($type->getName())
                : ($rest_request->get_param($parameter->getName()) ?? null);
        }

        return $dependencies;
    }

    /**
     * Builds the REST callback: resolves the controller, hydrates its
     * arguments, and turns any thrown exception into a JSON response.
     *
     * @since 1.0.0
     *
     * @return Closure The `register_rest_route()` callback.
     */
    protected function resolve_route(): Closure
    {
        return function ($rest_request) {
            try {
                if (!is_array($this->action) || count($this->action) !== 2) {
                    /* translators: %s: Route endpoint */
                    throw new InvalidRouteActionException(sprintf(esc_html__('Invalid controller action for the route %s', 'elemacy'), esc_html($this->endpoint)));
                }

                list($controller, $method) = $this->action;

                if (!class_exists($controller)) {
                    /* translators: %s: Controller class */
                    throw new InvalidRouteActionException(sprintf(esc_html__('Controller %s not found', 'elemacy'), esc_html($controller)));
                }

                $controller_instance = $this->container->make($controller);

                if (!method_exists($controller_instance, $method)) {
                    /* translators: 1: Method name, 2: Controller class */
                    throw new InvalidRouteActionException(sprintf(esc_html__('The method %1$s is missing in the controller %2$s', 'elemacy'), esc_html($method), esc_html($controller)));
                }

                $dependencies = $this->resolve_dependencies($controller_instance, $method, $rest_request);

                return $controller_instance->$method(...$dependencies);
            } catch (Throwable $exception) {
                return ApiExceptionHandler::get_response($exception);
            }
        };
    }
}
