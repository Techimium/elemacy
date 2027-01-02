<?php

namespace Elemacy\Tests\Integration;

use Elemacy\Tests\Integration\Fixtures\ThemePageRequest;

require_once __DIR__ . '/IntegrationTestCase.php';
require_once __DIR__ . '/fixtures/ThemePageRequest.php';

/**
 * A Single template renders inside the main query's loop, so content that is
 * only added there appears.
 * Each page is rendered as a visitor in its own PHP process.
 */
final class SingleTemplateLoopTest extends IntegrationTestCase
{
    private const THEME = 'elemacy-fixture';
    private const BODY = 'Single loop post body.';
    private const SHARE = '<p class="probe-share">Share</p>';
    private const NOTICE = '<p class="probe-loop-start">Notice</p>';

    private int $post_id;

    protected function setUp(): void
    {
        parent::setUp();
        $this->post_id = (int) wp_insert_post([
            'post_type' => 'post', 'post_status' => 'publish',
            'post_title' => 'Single loop post', 'post_content' => self::BODY,
        ]);
    }

    protected function tearDown(): void
    {
        try {
            wp_delete_post($this->post_id, true);
        } finally {
            parent::tearDown();
        }
    }

    private static function widget(string $id, string $type, array $settings): array
    {
        return ['id' => $id, 'elType' => 'widget', 'widgetType' => $type, 'settings' => $settings, 'elements' => []];
    }

    /** A Single template that prints the viewed post's content, between two headings. */
    private function single(string $layout = '', array $extra = []): int
    {
        $tag = '[elementor-tag id="probe" name="elemacy-post-content" settings="%7B%7D"]';
        $id = $this->documents->create_everywhere('Single loop template', 'single', 'publish', [[
            'id' => 'loop001', 'elType' => 'container', 'settings' => [],
            'elements' => array_merge([
                self::widget('loop002', 'heading', ['title' => 'Template before']),
                self::widget('loop003', 'text-editor', ['editor' => 'static', '__dynamic__' => ['editor' => $tag]]),
            ], $extra),
        ]]);
        if ('' !== $layout) {
            update_post_meta($id, '_wp_page_template', $layout);
        }

        return $id;
    }

    private function visit(array $request = []): array
    {
        return ThemePageRequest::render(self::THEME, get_permalink($this->post_id), 'guest', [], false, ['loop_start' => self::NOTICE], $request + [
            'main_loop_content' => self::SHARE,
            'options' => ['elementor_element_cache_ttl' => 'disable'],
        ]);
    }

    public function layouts(): array
    {
        return ['Default' => [''], 'Canvas' => ['elementor_canvas'], 'Full Width' => ['elementor_header_footer']];
    }

    /** @dataProvider layouts */
    public function testAPluginGuardedByTheMainLoopExtendsTheContentOnce(string $layout): void
    {
        $this->single($layout);
        $page = $this->visit();

        self::assertStringContainsString('Template before', $page['html']);
        self::assertSame(1, substr_count($page['html'], self::BODY));
        self::assertSame(1, substr_count($page['html'], self::SHARE), $page['html']);
    }

    /** @dataProvider layouts */
    public function testOutputAtTheStartOfTheLoopLandsInsideTheBody(string $layout): void
    {
        $this->single($layout);
        $html = $this->visit()['html'];

        self::assertSame(1, substr_count($html, self::NOTICE), $html);
        self::assertGreaterThan(strpos($html, '<body'), strpos($html, self::NOTICE));
        self::assertLessThan(strpos($html, 'Template before'), strpos($html, self::NOTICE));
    }

    public function testTheMainQueryIsBackAtItsStartForTheFooter(): void
    {
        $this->single();

        self::assertSame(['current_post' => -1, 'in_the_loop' => false, 'post' => $this->post_id], $this->visit()['footer_query']);
    }

    public function testTheMainQueryIsBackAtItsStartAfterAFailingWidget(): void
    {
        $this->single('', [self::widget('loop004', 'elemacy-fixture-throws', [])]);
        $page = $this->visit();

        self::assertStringNotContainsString('Template before', $page['html'], 'Sanity: the template failed.');
        self::assertSame(['current_post' => -1, 'in_the_loop' => false, 'post' => $this->post_id], $page['footer_query']);
    }

    public function testTheTemplatesOwnUrlDoesNotEnterTheLoopForItself(): void
    {
        $id = $this->single();
        $page = ThemePageRequest::render(self::THEME, get_permalink($id), 'admin', [], false, [], ['main_loop_content' => self::SHARE]);

        self::assertNotNull($page['footer_query']);
        self::assertFalse($page['footer_query']['in_the_loop']);
    }
}
