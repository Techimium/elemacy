<?php

namespace Elemacy\Tests\Integration;

use Elementor\Plugin;

require_once __DIR__ . '/IntegrationTestCase.php';

/**
 * What a dynamic tag may print when its text comes from a template author or
 * from a visitor. Every case renders a real Elementor Text Editor widget,
 * which runs shortcodes on the finished tag value and prints it unescaped.
 */
final class DynamicTagSafetyTest extends IntegrationTestCase
{
    private const VISITOR_SHORTCODE = 'elemacy_probe_secret';
    private const FORM_SHORTCODE = 'elemacy_probe_form';

    /** @var int[] */
    private array $posts = [];
    private int $author = 0;
    private array $previous_get = [];

    /** @var mixed */
    private $previous_cache_ttl;

    protected function setUp(): void
    {
        parent::setUp();

        // Element caching would print an [elementor-element] placeholder
        // instead of rendering the tag.
        $this->previous_cache_ttl = get_option('elementor_element_cache_ttl');
        update_option('elementor_element_cache_ttl', 'disable');
        $this->previous_get = $_GET;

        add_shortcode(self::VISITOR_SHORTCODE, static function (): string {
            return 'SECRET-OUTPUT';
        });
        add_shortcode(self::FORM_SHORTCODE, static function (): string {
            return '<form class="probe-form"><input name="probe"></form>';
        });
    }

    protected function tearDown(): void
    {
        try {
            $_GET = $this->previous_get;
            remove_shortcode(self::VISITOR_SHORTCODE);
            remove_shortcode(self::FORM_SHORTCODE);
            wp_reset_query();

            foreach ($this->posts as $post) {
                wp_delete_post($post, true);
            }

            if ($this->author) {
                require_once ABSPATH . 'wp-admin/includes/user.php';
                wp_delete_user($this->author);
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

    private function page(): int
    {
        $page = (int) wp_insert_post([
            'post_type' => 'page',
            'post_status' => 'publish',
            'post_title' => 'Dynamic tag safety probe',
            'post_author' => get_current_user_id(),
        ]);
        $this->posts[] = $page;
        update_post_meta($page, '_elementor_edit_mode', 'builder');
        update_post_meta($page, '_elementor_version', ELEMENTOR_VERSION);

        return $page;
    }

    private static function elements(string $tag, array $settings, string $around = '%s'): array
    {
        $text = '[elementor-tag id="probe" name="' . $tag . '" settings="' . rawurlencode((string) wp_json_encode((object) $settings)) . '"]';

        return [[
            'id' => 'probe1',
            'elType' => 'container',
            'settings' => [],
            'elements' => [[
                'id' => 'probe2',
                'elType' => 'widget',
                'widgetType' => 'text-editor',
                'settings' => ['editor' => 'static', '__dynamic__' => ['editor' => sprintf($around, $text)]],
                'elements' => [],
            ]],
        ]];
    }

    private function render(int $page): string
    {
        return (string) Plugin::$instance->frontend->get_builder_content($page, true);
    }

    private function render_tag(string $tag, array $settings, string $around = '%s'): string
    {
        $page = $this->page();
        update_post_meta($page, '_elementor_data', wp_slash((string) wp_json_encode(self::elements($tag, $settings, $around))));

        return $this->render($page);
    }

    public function testAnAuthorCannotPrintScriptThroughTheShortcodeTag(): void
    {
        $this->author = (int) wp_insert_user([
            'user_login' => 'probe_author_' . wp_generate_password(6, false),
            'user_pass' => wp_generate_password(),
            'role' => 'author',
        ]);
        wp_set_current_user($this->author);
        self::assertFalse(current_user_can('unfiltered_html'), 'Sanity: an Author may not post unfiltered HTML.');

        $post = (int) wp_insert_post(['post_title' => 'Author probe', 'post_status' => 'publish', 'post_author' => $this->author]);
        $this->posts[] = $post;
        $document = Plugin::$instance->documents->get($post);
        self::assertTrue((bool) $document->save(['elements' => self::elements('elemacy-shortcode', [
            'shortcode' => '<img src=x onerror=alert(1)><script>alert(2)</script>',
        ])]), 'Sanity: an Author can save an Elementor post.');
        update_post_meta($post, '_elementor_edit_mode', 'builder');

        $html = $this->render($post);

        self::assertStringContainsString('elementor-widget-text-editor', $html);
        self::assertStringNotContainsString('onerror', $html);
        self::assertStringNotContainsString('<script>alert(2)', $html);
    }

    public function testAFormShortcodeKeepsItsFields(): void
    {
        $html = $this->render_tag('elemacy-shortcode', ['shortcode' => '<div class="box">[' . self::FORM_SHORTCODE . ' id="1" title=\'A\']</div>']);

        self::assertStringContainsString('<div class="box"><form class="probe-form"><input name="probe"></form></div>', $html);
    }

    public function testARequestParameterCannotRunAShortcode(): void
    {
        $_GET['probe_name'] = '[' . self::VISITOR_SHORTCODE . ']';

        // Beside a real shortcode, so the widget's shortcode pass really runs.
        $html = $this->render_tag('elemacy-request-parameter', ['type' => 'get', 'param' => 'probe_name'], '%s [' . self::FORM_SHORTCODE . ']');

        self::assertStringContainsString('probe-form', $html, 'Sanity: the widget runs the author\'s own shortcode.');
        self::assertStringContainsString(self::VISITOR_SHORTCODE, $html, 'The visitor\'s text is still shown.');
        self::assertStringNotContainsString('SECRET-OUTPUT', $html);
        // On an ordinary page WordPress runs shortcodes once more over the whole content.
        self::assertStringNotContainsString('SECRET-OUTPUT', do_shortcode($html));
    }

    /** @dataProvider searchTermTags */
    public function testASearchTermCannotRunAShortcode(string $tag): void
    {
        $page = $this->page();
        update_post_meta($page, '_elementor_data', wp_slash((string) wp_json_encode(self::elements($tag, []))));
        query_posts(['s' => '[' . self::VISITOR_SHORTCODE . ']']);
        self::assertTrue(is_search(), 'Sanity: the main query is a search.');

        $html = $this->render($page);

        self::assertStringContainsString(self::VISITOR_SHORTCODE, $html, 'The search term is still shown.');
        self::assertStringNotContainsString('SECRET-OUTPUT', $html);
        self::assertStringNotContainsString('SECRET-OUTPUT', do_shortcode($html));
    }

    public function searchTermTags(): array
    {
        return ['Archive Title' => ['elemacy-archive-title'], 'Page Title' => ['elemacy-page-title']];
    }

    public function testCommentsNumberPrintsAPercentSign(): void
    {
        $page = $this->page();
        update_post_meta($page, '_elementor_data', wp_slash((string) wp_json_encode(self::elements('elemacy-comments-number', [
            'many_text' => '%s comments, 50% off',
        ]))));
        foreach ([1, 2, 3] as $number) {
            wp_insert_comment(['comment_post_ID' => $page, 'comment_content' => 'Probe ' . $number, 'comment_approved' => 1]);
        }
        query_posts(['p' => $page, 'post_type' => 'page']);
        the_post();

        self::assertStringContainsString('3 comments, 50% off', $this->render($page));
    }

    public function testACustomFieldHoldingZeroIsPrinted(): void
    {
        $page = $this->page();
        update_post_meta($page, 'probe_stock', '0');
        update_post_meta($page, '_elementor_data', wp_slash((string) wp_json_encode(self::elements('elemacy-post-custom-field', [
            'custom_key' => 'probe_stock',
        ], 'Stock: %s.'))));
        query_posts(['p' => $page, 'post_type' => 'page']);
        the_post();

        self::assertStringContainsString('Stock: 0.', $this->render($page));
    }
}
