<?php

/** One actual WordPress AJAX request per process, including native JSON/die handling. */
define('DOING_AJAX', true);
require dirname(__DIR__) . '/bootstrap.php';

class ElemacyFixtureAjaxRouter extends \Elemacy\Http\AjaxRouter
{
    protected static $routes = [];
}

class ElemacyFixtureAjaxController
{
    public static int $constructed = 0;

    public function __construct()
    {
        ++self::$constructed;
    }

    public function index()
    {
        wp_send_json_success(['constructed' => self::$constructed, 'executed' => 1]);
    }
}

class ElemacyFixtureUnrelatedAjaxController
{
    public function __construct()
    {
        throw new Error('secret-constructor-must-be-lazy');
    }

    public function index()
    {
        throw new Error('must-not-run');
    }
}

wp_set_current_user(0);
$case = $argv[1] ?? '';
if ($case === 'omitted') {
    add_filter('doing_it_wrong_trigger_error', '__return_false');
    ElemacyFixtureAjaxRouter::add_action('elemacy_fixture_omitted', [ElemacyFixtureAjaxController::class, 'index']);
    ElemacyFixtureAjaxRouter::register();
    wp_send_json_success(['registered' => (bool) has_action('wp_ajax_nopriv_elemacy_fixture_omitted'), 'constructed' => ElemacyFixtureAjaxController::$constructed]);
}
ElemacyFixtureAjaxRouter::add_action('elemacy_fixture_good', [ElemacyFixtureAjaxController::class, 'index'])->for_public();
ElemacyFixtureAjaxRouter::add_action('elemacy_fixture_broken', [ElemacyFixtureUnrelatedAjaxController::class, 'index'])->for_public();
ElemacyFixtureAjaxRouter::register();
do_action('wp_ajax_nopriv_elemacy_fixture_' . ($case === 'broken' ? 'broken' : 'good'));
