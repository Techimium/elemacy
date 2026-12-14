<?php

/** Pure registration invariants; actual REST/AJAX responses live in integration. */
class TransportRouteProbe extends \Elemacy\Http\Route
{
    protected static array $routes = [];
    protected static string $namespace_name = 'fixture';

    public function contract(): array
    {
        return [$this->namespace, $this->endpoint, $this->middleware];
    }
}

check('A route keeps its middleware in order and the namespace it was registered under', static function () {
    TransportRouteProbe::get('/leaf', ['Controller', 'index'])->middleware(['Outer', 'Inner']);
    TransportRouteProbe::set_namespace('later');
    $after = TransportRouteProbe::get('/after', ['Controller', 'index']);
    return TransportRouteProbe::get_routes()[0]->contract() === ['fixture', '/leaf', ['Outer', 'Inner']]
        && $after->contract() === ['later', '/after', []];
});

class TransportAjaxProbe extends \Elemacy\Http\AjaxRouter
{
    protected static $routes = [];
}
class TransportNeverConstructedController
{
    public function __construct()
    {
        throw new \Error('Registration eagerly constructed an unrelated handler.');
    }
    public function index()
    {
    }
}

check('AJAX registration is lazy even for a controller whose constructor throws', static function () {
    TransportAjaxProbe::add_action('elemacy_transport_lazy_fixture', [TransportNeverConstructedController::class, 'index'])->for_public();
    TransportAjaxProbe::register();
    return true;
});
