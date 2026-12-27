<?php

namespace Elemacy\Tests\Integration;

use Elemacy\Widgets\PostComments\PostComments;

require_once __DIR__ . '/IntegrationTestCase.php';

/**
 * The Post Comments widget prints the viewed post's comments and form on a
 * single post, with the theme's comments template or WordPress's own, and
 * nothing where there is no single post.
 */
final class PostCommentsWidgetTest extends IntegrationTestCase
{
    /** @var list<int> */
    private array $posts = [];

    private string $theme = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->theme = get_stylesheet();
    }

    protected function tearDown(): void
    {
        try {
            wp_reset_query();
            switch_theme($this->theme);
            foreach ($this->posts as $id) {
                wp_delete_post($id, true);
            }
        } finally {
            parent::tearDown();
        }
    }

    public function testItShowsTheCommentsAndFormOfTheViewedPost(): void
    {
        $post = $this->post('open');
        $this->comment($post, 'A first visitor comment');
        query_posts(['p' => $post]);
        the_post();

        $html = $this->render();

        self::assertStringContainsString('A first visitor comment', $html);
        self::assertStringContainsString('id="commentform"', $html);
    }

    public function testABlockThemeGetsWordPressCommentMarkup(): void
    {
        if (!wp_get_theme('twentytwentyfive')->exists()) {
            self::markTestSkipped('Twenty Twenty-Five is not installed on the test site.');
        }
        switch_theme('twentytwentyfive');
        $post = $this->post('open');
        $this->comment($post, 'Block theme comment');
        query_posts(['p' => $post]);
        the_post();

        $html = $this->render();

        self::assertStringContainsString('Block theme comment', $html);
        self::assertStringContainsString('elemacy-post-comments__list', $html);
        self::assertStringContainsString('id="commentform"', $html);
    }

    public function testAPostWithClosedCommentsAndNoneShowsNothing(): void
    {
        $post = $this->post('closed');
        query_posts(['p' => $post]);
        the_post();

        self::assertSame('', trim($this->render()));
    }

    public function testNothingShowsOffASinglePost(): void
    {
        $this->post('open');
        query_posts(['post_type' => 'post']);

        self::assertSame('', trim($this->render()));
    }

    private function post(string $comment_status): int
    {
        $id = wp_insert_post([
            'post_title'     => 'Comments ' . $comment_status,
            'post_status'    => 'publish',
            'comment_status' => $comment_status,
        ]);
        self::assertIsInt($id);
        $this->posts[] = $id;

        return $id;
    }

    private function comment(int $post, string $text): void
    {
        wp_insert_comment([
            'comment_post_ID'  => $post,
            'comment_content'  => $text,
            'comment_approved' => 1,
            'comment_author'   => 'Visitor',
        ]);
    }

    private function render(): string
    {
        $widget = new PostComments([
            'id'         => 'pc00001',
            'elType'     => 'widget',
            'widgetType' => 'elemacy-post-comments',
            'settings'   => [],
        ], []);
        $method = new \ReflectionMethod($widget, 'render');
        $method->setAccessible(true);

        ob_start();
        try {
            $method->invoke($widget);
        } finally {
            $html = (string) ob_get_clean();
        }

        return $html;
    }
}
