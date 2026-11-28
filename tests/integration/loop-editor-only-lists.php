<?php

namespace Elemacy\Tests\Integration;

use Elemacy\Loop\Access\PaginationContextSigner;
use Elemacy\Loop\Access\PublicRenderPolicy;
use Elemacy\Loop\Access\PublishedLoopDefinitionResolver;
use Elemacy\Loop\LoopDataSourceRegistry;
use Elemacy\Loop\Placement\PlacementResolverRegistry;
use Elemacy\TemplateLibrary\LibraryPostType;
use Elemacy\TemplateLibrary\TypeRegistry;
use Elemacy\Tests\Integration\Fixtures\EditorControls;
use Elemacy\Tests\Integration\Fixtures\RequestSimulator;
use Elementor\Plugin;

require_once __DIR__ . '/IntegrationTestCase.php';
require_once __DIR__ . '/fixtures/EditorControls.php';
require_once __DIR__ . '/fixtures/RequestSimulator.php';

/** Ends WordPress's JSON response without letting the AJAX router catch it. */
final class EditorOnlyListsResponseFinished extends \Error
{
}

/**
 * Task 6.1 / design D8: the Loop Item template dropdown lists every library
 * template, an unbounded query. Elementor registers a widget's controls on
 * visitor pages and on the pagination endpoint too, so that list is built
 * only while Elementor builds editor configuration.
 *
 * Elementor registers a widget type's controls once per process, so each
 * request below first drops the Loop Grid's control stack: the request then
 * registers the controls itself, as a fresh visitor or AJAX request does.
 */
final class LoopEditorOnlyListsTest extends IntegrationTestCase
{
    private const WIDGET_ID = 'eac7001';

    private RequestSimulator $request;
    /** @var int[] */
    private array $posts = [];
    private int $template = 0;
    /** @var array<int, array> */
    private array $unbounded = [];
    /** @var array<int, array> Pro's ACF Repeater "Post/Page" option query (post_type any, 100 by title). */
    private array $acf_options = [];
    /** @var mixed */
    private $previous_cache_ttl;

    protected function setUp(): void
    {
        parent::setUp();
        // The bootstrap loads wp-load.php, not wp-admin, so the screen API is not loaded yet.
        require_once ABSPATH . 'wp-admin/includes/class-wp-screen.php';
        require_once ABSPATH . 'wp-admin/includes/screen.php';
        $this->request = new RequestSimulator();
        $this->template = $this->documents->create('Editor-only list item ' . bin2hex(random_bytes(3)), 'loop');
        foreach (range(1, 4) as $i) {
            $this->posts[] = (int) wp_insert_post([
                'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Editor-only list post ' . $i,
                'post_date' => wp_date('Y-m-d H:i:s', time() - 3600 - $i * 60),
            ]);
        }
        add_action('pre_get_posts', [$this, 'observe']);
        // Element caching would print the grid as an [elementor-element]
        // placeholder instead of rendering it.
        $this->previous_cache_ttl = get_option('elementor_element_cache_ttl');
        update_option('elementor_element_cache_ttl', 'disable');
    }

    protected function tearDown(): void
    {
        try {
            remove_action('pre_get_posts', [$this, 'observe']);
            $this->request->restore();
            foreach (array_reverse($this->posts) as $id) {
                wp_delete_post($id, true);
            }
            if (false === $this->previous_cache_ttl) {
                delete_option('elementor_element_cache_ttl');
            } else {
                update_option('elementor_element_cache_ttl', $this->previous_cache_ttl);
            }
        } finally {
            parent::tearDown();
        }
    }

    /** Records every library query that asks for all matches at once. */
    public function observe(\WP_Query $query): void
    {
        $type = (array) $query->get('post_type');
        if (in_array(LibraryPostType::POST_TYPE, $type, true) && (-1 === (int) $query->get('posts_per_page') || $query->get('nopaging'))) {
            $this->unbounded[] = $query->query_vars;
        }
        if ('any' === $query->get('post_type') && 100 === (int) $query->get('posts_per_page') && 'title' === $query->get('orderby') && $query->get('no_found_rows')) {
            $this->acf_options[] = $query->query_vars;
        }
    }

    /** Pro's ACF Repeater source registers the post picker only with Pro and ACF Pro active. */
    private function acfRepeaterAvailable(): bool
    {
        return class_exists(\ElemacyPro\Extensions\LoopBuilder\DataSources\AcfRepeater\AcfRepeaterDataSource::class)
            && function_exists('acf_is_field_type') && acf_is_field_type('repeater');
    }

    public function testAVisitorPageRendersTheGridWithoutListingEveryTemplate(): void
    {
        $owner = $this->hostPage();
        $this->request->visit(get_permalink($owner));
        wp_set_current_user(0);
        $this->forgetControls();
        $this->unbounded = [];
        $this->acf_options = [];

        // The page's own content, as its the_content filter renders it
        // (get_builder_content_for_display() refuses the queried post itself).
        $html = (string) Plugin::$instance->frontend->get_builder_content($owner);

        self::assertStringContainsString('data-elemacy-item="', $html, 'The grid still renders its items.');
        self::assertSame([], $this->unbounded, 'A visitor\'s page ran the editor\'s template list query.');
        if ($this->acfRepeaterAvailable()) {
            self::assertSame([], $this->acf_options, 'A visitor\'s page ran the ACF Repeater post-option query.');
        }
    }

    public function testAPaginationRequestAnswersWithoutListingEveryTemplate(): void
    {
        $owner = $this->hostPage();
        $this->request->visit(get_permalink($owner));
        $payload = $this->payload($owner, 2);
        $original_post = $_POST;
        $original_get = $_GET;
        $original_request = $_REQUEST;
        $original_screen = $GLOBALS['current_screen'] ?? null;
        $level = ob_get_level();
        $body = null;
        // The first wp_die() ends the response. The AJAX router catches the
        // exception that stands in for exit and answers again, so keep only
        // what was sent before it.
        $stop = static function () use (&$body, &$level) {
            return static function () use (&$body, &$level): void {
                if (null === $body) {
                    $body = '';
                    while (ob_get_level() > $level) {
                        $body = ob_get_clean() . $body;
                    }
                    ob_start();
                }
                throw new EditorOnlyListsResponseFinished();
            };
        };

        wp_set_current_user(0);
        $this->forgetControls();
        $this->unbounded = [];
        $this->acf_options = [];
        // As on admin-ajax.php: an admin request, over AJAX, for the public action.
        set_current_screen('dashboard');
        add_filter('wp_doing_ajax', '__return_true');
        add_filter('wp_die_handler', $stop);
        add_filter('wp_die_ajax_handler', $stop);
        $_GET = [];
        $_POST = wp_slash(['action' => 'elemacy_loop_builder_pagination', 'request' => wp_json_encode($payload), 'paginate_base' => '']);
        $_REQUEST = $_POST;
        $level = ob_get_level();
        ob_start();
        try {
            do_action('wp_ajax_nopriv_elemacy_loop_builder_pagination');
        } catch (EditorOnlyListsResponseFinished $finished) {
            // The JSON response is complete.
        } finally {
            $rest = '';
            while (ob_get_level() > $level) {
                $rest = ob_get_clean() . $rest;
            }
            $body = $body ?? $rest;
            remove_filter('wp_doing_ajax', '__return_true');
            remove_filter('wp_die_handler', $stop);
            remove_filter('wp_die_ajax_handler', $stop);
            $_POST = $original_post;
            $_GET = $original_get;
            $_REQUEST = $original_request;
            $GLOBALS['current_screen'] = $original_screen;
        }

        $response = json_decode($body, true);
        self::assertTrue($response['success'] ?? false, 'Page 2 must succeed: ' . $body);
        self::assertStringContainsString('data-elemacy-item="', $response['data']['items']);
        self::assertSame([], $this->unbounded, 'The pagination request ran the editor\'s template list query.');
        if ($this->acfRepeaterAvailable()) {
            self::assertSame([], $this->acf_options, 'The pagination request ran the ACF Repeater post-option query.');
        }
    }

    /** The observer above sees the query when the editor does build the list. */
    public function testTheEditorStillListsEveryTemplateWithTheSavedOneAvailable(): void
    {
        $original_screen = $GLOBALS['current_screen'] ?? null;
        set_current_screen('dashboard');
        try {
            $widget = $this->forgetControls();
            $this->unbounded = [];
            $this->acf_options = [];
            // Elementor strips control options outside its editor, preview
            // and REST requests, which it decides once per process.
            $options = EditorControls::of($widget)['template_id']['options'] ?? [];
        } finally {
            $GLOBALS['current_screen'] = $original_screen;
            $this->forgetControls();
        }

        self::assertArrayHasKey($this->template, $options, 'The editor dropdown lists the Loop Item template.');
        self::assertNotSame([], $this->unbounded, 'The editor builds the list with the unbounded query this test watches for.');
    }

    /** Pro's ACF Repeater post picker is filled in the editor, from the capped query the visitor cases must not run. */
    public function testTheEditorFillsTheAcfRepeaterPostPicker(): void
    {
        if (!$this->acfRepeaterAvailable()) {
            self::markTestSkipped('Requires Pro (--with-pro) and an available ACF Pro installation (--acf-plugin).');
        }
        $original_screen = $GLOBALS['current_screen'] ?? null;
        set_current_screen('dashboard');
        try {
            $widget = $this->forgetControls();
            $this->acf_options = [];
            $controls = EditorControls::of($widget);
            $picker = $controls[\ElemacyPro\Extensions\LoopBuilder\DataSources\AcfRepeater\AcfRepeaterSettings::POST_ID] ?? null;
        } finally {
            $GLOBALS['current_screen'] = $original_screen;
            $this->forgetControls();
        }

        self::assertNotNull($picker, 'The ACF Repeater Post/Page control is registered.');
        self::assertNotSame([], $this->acf_options, 'The editor runs the ACF Repeater post-option query.');
        self::assertNotSame([], $picker['options'] ?? [], 'The editor fills the ACF Repeater post picker.');
    }

    /** Drops the Loop Grid's registered controls, so the next request registers them again. */
    private function forgetControls(): \Elementor\Widget_Base
    {
        $widget = Plugin::$instance->widgets_manager->get_widget_types('elemacy-loop-grid');
        self::assertNotNull($widget);
        Plugin::$instance->controls_manager->delete_stack($widget);
        // The widget type also keeps the list it looked up last.
        $cached = new \ReflectionProperty(\Elemacy\Modules\LoopBuilder\Widgets\LoopWidget::class, 'loop_templates');
        $cached->setAccessible(true);
        $cached->setValue($widget, null);

        return $widget;
    }

    private function hostPage(): int
    {
        $page = Plugin::instance()->documents->create('wp-page', [
            'post_type' => 'page', 'post_title' => 'Editor-only lists host ' . bin2hex(random_bytes(3)), 'post_status' => 'draft',
        ]);
        if (is_wp_error($page)) {
            throw new \RuntimeException($page->get_error_message());
        }
        $this->posts[] = $page->get_main_id();
        $settings = [
            'template_id' => $this->template, 'data_source' => 'posts', 'post_type' => 'post', 'posts_per_page' => 2,
            'orderby' => 'date', 'order' => 'DESC', 'exclude_current_post' => '', 'pagination_type' => 'numbers', 'pagination_ajax' => 'yes',
        ];
        $elements = [[
            'id' => 'eac7000', 'elType' => 'container', 'settings' => [],
            'elements' => [['id' => self::WIDGET_ID, 'elType' => 'widget', 'widgetType' => 'elemacy-loop-grid', 'settings' => $settings, 'elements' => []]],
        ]];
        if (!$page->save(['elements' => $elements, 'settings' => ['post_status' => 'publish']])) {
            throw new \RuntimeException('Could not save the host page.');
        }

        return $page->get_main_id();
    }

    private function payload(int $owner, int $page): array
    {
        $policy = new PublicRenderPolicy(TypeRegistry::instance(), LoopDataSourceRegistry::instance());
        $definition = (new PublishedLoopDefinitionResolver($policy))->find($owner, self::WIDGET_ID);
        self::assertNotNull($definition, 'The saved grid must be a published loop definition.');
        $placement = PlacementResolverRegistry::instance()->resolve_current($owner);
        self::assertNotNull($placement, 'The host page must resolve as the current placement.');
        $context = (new PaginationContextSigner())->sign($owner, self::WIDGET_ID, $definition->fingerprint(), $placement['type'], $placement['facts']);

        return [
            'version' => 1, 'owner_id' => $owner, 'widget_id' => self::WIDGET_ID,
            'page' => $page, 'fingerprint' => $definition->fingerprint(), 'context' => $context,
        ];
    }
}
