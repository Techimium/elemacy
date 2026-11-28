<?php

namespace Elemacy\Tests\Integration;

use Elementor\Plugin;

require_once __DIR__ . '/IntegrationTestCase.php';

/**
 * What every Elemacy widget shares on a real Elementor: the wrapper rule, the
 * settings a widget built on an Elementor widget saves, and the choice lists
 * that only the editor needs.
 */
final class WidgetPlatformTest extends IntegrationTestCase
{
    /** @var int[] */
    private array $templates = [];

    /** @var \WP_Screen|null */
    private $previous_screen;

    protected function setUp(): void
    {
        parent::setUp();
        // The bootstrap loads wp-load.php, not wp-admin, so the screen API is not loaded yet.
        require_once ABSPATH . 'wp-admin/includes/class-wp-screen.php';
        require_once ABSPATH . 'wp-admin/includes/screen.php';
        $this->previous_screen = $GLOBALS['current_screen'] ?? null;
    }

    protected function tearDown(): void
    {
        try {
            remove_all_filters('wp_doing_ajax');
            unset($_REQUEST['action']);
            // Any set screen makes is_admin() true; put back the visitor request.
            $GLOBALS['current_screen'] = $this->previous_screen; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- restoring what the test replaced.

            foreach ($this->templates as $id) {
                wp_delete_post($id, true);
            }
            $this->templates = [];
        } finally {
            parent::tearDown();
        }
    }

    /**
     * Elemacy's and Elemacy Pro's own widgets. A third-party widget may use
     * the `elemacy-` prefix too (the fixture site has one), so the class
     * decides, not the name.
     *
     * @return array<string, \Elementor\Widget_Base>
     */
    private function elemacy_widgets(): array
    {
        return array_filter(
            Plugin::$instance->widgets_manager->get_widget_types(),
            static fn (\Elementor\Widget_Base $widget, string $name): bool => 0 === strpos($name, 'elemacy-')
                && 1 === preg_match('/^Elemacy(Pro)?\\\\/', get_class($widget)),
            ARRAY_FILTER_USE_BOTH
        );
    }

    public function testEveryWidgetFollowsElementorsOptimizedMarkupSetting(): void
    {
        $widgets   = $this->elemacy_widgets();
        $optimized = Plugin::$instance->experiments->is_feature_active('e_optimized_markup');

        self::assertGreaterThanOrEqual(8, count($widgets), 'The Elemacy widgets must be registered for this check to mean anything.');

        foreach ($widgets as $name => $widget) {
            self::assertSame(!$optimized, $widget->has_widget_inner_wrapper(), $name . ' must keep the inner wrapper exactly when optimized markup is off.');
        }
    }

    public function testTheAcfGalleryKeepsItsFieldNameUnderItsOwnSetting(): void
    {
        $widgets = $this->elemacy_widgets();

        if (!isset($widgets['elemacy-acf-gallery'])) {
            self::markTestSkipped('The ACF Gallery widget needs ACF.');
        }

        $controls = $widgets['elemacy-acf-gallery']->get_controls();

        self::assertArrayHasKey('gallery_field', $controls);
        self::assertSame('text', $controls['gallery_field']['type']);
        self::assertSame('gallery', $controls['gallery_field']['default']);
        self::assertArrayNotHasKey('wp_gallery', $controls, 'Elementor\'s image-list setting must not be reused to hold a field name.');
    }

    public function testTheLoopTemplateListIsBuiltForTheEditorOnly(): void
    {
        $this->templates[] = $this->documents->create('Editor-only list template', 'loop', 'publish');
        $template = end($this->templates);

        $class  = get_class(Plugin::$instance->widgets_manager->get_widget_types('elemacy-loop-grid'));
        $list   = new \ReflectionMethod($class, 'get_elementor_templates');
        $list->setAccessible(true);
        $choices = static fn (): array => $list->invoke(new $class());

        self::assertSame([''], array_keys($choices()), 'A visitor request must not look the templates up.');

        set_current_screen('dashboard');
        add_filter('wp_doing_ajax', '__return_true');

        $_REQUEST['action'] = 'elemacy_loop_builder_pagination';
        self::assertSame([''], array_keys($choices()), 'A public pagination request runs on admin-ajax and must not look the templates up either.');

        $_REQUEST['action'] = 'elementor_ajax';
        self::assertArrayHasKey($template, $choices(), 'Elementor\'s editor channel gets every Loop Item template.');

        remove_all_filters('wp_doing_ajax');
        unset($_REQUEST['action']);
        self::assertArrayHasKey($template, $choices(), 'The editor screen itself gets them too.');
    }
}
