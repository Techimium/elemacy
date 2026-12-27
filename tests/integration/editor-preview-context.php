<?php

namespace Elemacy\Tests\Integration;

use Elemacy\Core\Container;
use Elemacy\Elementor\Preview\PreviewManager;
use Elemacy\Elementor\Documents\SinglePostPreviewDocument;
use Elemacy\Conditions\ConditionRepository;

require_once __DIR__ . '/IntegrationTestCase.php';

/**
 * The editor previews a Single or Loop Item template against the newest post
 * of the type it targets, and every widget re-render uses that same post.
 */
final class EditorPreviewContextTest extends IntegrationTestCase
{
    private const BOOK = 'elemacy_test_pbook';

    /** @var int[] */
    private array $posts = [];

    protected function setUp(): void
    {
        parent::setUp();
        register_post_type(self::BOOK, ['public' => true, 'label' => 'Books']);
    }

    protected function tearDown(): void
    {
        try {
            foreach ($this->posts as $id) {
                wp_delete_post($id, true);
            }
            unregister_post_type(self::BOOK);
        } finally {
            parent::tearDown();
        }
    }

    /** A local date $seconds ago: newer than any fixture content, never scheduled. */
    private static function ago(int $seconds): string
    {
        return wp_date('Y-m-d H:i:s', time() - $seconds);
    }

    private function content(string $type, string $title, string $date): int
    {
        $id = wp_insert_post(['post_type' => $type, 'post_status' => 'publish', 'post_title' => $title, 'post_date' => $date], true);
        self::assertIsInt($id);
        $this->posts[] = $id;

        return $id;
    }

    private function single_for(string $post_type): int
    {
        $template = $this->documents->create('Preview single ' . $post_type, 'single', 'draft');
        (new ConditionRepository())->save($template, [[
            'id' => 'r1', 'type' => 'singular/post_type', 'operator' => 'include', 'value' => $post_type,
        ]]);

        return $template;
    }

    private function preview_id(int $template): int
    {
        $document = \Elementor\Plugin::instance()->documents->get($template, false);
        self::assertInstanceOf(SinglePostPreviewDocument::class, $document);

        return $document->get_preview_post_id();
    }

    public function test_auto_ignores_a_newer_page_for_a_posts_template(): void
    {
        $post = $this->content('post', 'Newest post', self::ago(120));
        $this->content('page', 'Even newer page', self::ago(60));

        self::assertSame($post, $this->preview_id($this->single_for('post')));
    }

    public function test_auto_follows_a_custom_post_type_condition(): void
    {
        $book = $this->content(self::BOOK, 'Newest book', self::ago(120));
        $this->content('post', 'Newer post', self::ago(60));

        self::assertSame($book, $this->preview_id($this->single_for(self::BOOK)));
    }

    public function test_auto_prefers_posts_when_the_condition_names_no_type(): void
    {
        $post = $this->content('post', 'Newest post', self::ago(120));
        $this->content('page', 'Even newer page', self::ago(60));

        self::assertSame($post, $this->preview_id($this->single_for('')));
    }

    public function test_loop_item_auto_prefers_posts(): void
    {
        $post = $this->content('post', 'Newest post', self::ago(120));
        $this->content('page', 'Even newer page', self::ago(60));
        $loop = $this->documents->create('Preview loop', 'loop', 'draft');

        $document = \Elementor\Plugin::instance()->documents->get($loop, false);
        $item = $document->get_preview_item();

        self::assertNotNull($item);
        self::assertInstanceOf(\Elemacy\Loop\Contracts\NativePostItemInterface::class, $item);
        self::assertSame($post, (int) $item->get_post()->ID);
    }

    public function test_a_widget_re_render_uses_the_preview_post(): void
    {
        $post = $this->content('post', 'Preview subject post', self::ago(120));
        $template = $this->single_for('post');
        $tag = '[elementor-tag id="a1b2c3d" name="elemacy-post-title" settings="%7B%7D"]';

        $result = Container::instance()->make(PreviewManager::class)->render_widget([
            'editor_post_id' => $template,
            'data' => [
                'id' => 'a1b2c3e', 'elType' => 'widget', 'widgetType' => 'heading',
                'settings' => ['title' => 'x', '__dynamic__' => ['title' => $tag]],
            ],
        ]);

        self::assertStringContainsString('Preview subject post', $result['render']);
        self::assertStringNotContainsString('Preview single post', $result['render']);
        self::assertSame($post, $this->preview_id($template));
        wp_reset_query();
    }
}
