<?php

namespace Elemacy\Http\Exceptions;

defined('ABSPATH') || exit;

/**
 * Thrown when a route's action is misconfigured — a missing controller, an
 * unknown method, or malformed action syntax. Extends HttpException so it
 * carries a status and renders as a clean API error.
 *
 * @since 1.0.0
 */
class InvalidRouteActionException extends HttpException
{
}
