<?php

namespace Elemacy\Tests\Integration;

use Elemacy\Core\Container;
use Elemacy\Elementor\Documents\SinglePostPreviewDocument;
use Elemacy\Elementor\Preview\PreviewManager;

require_once __DIR__ . '/IntegrationTestCase.php';

/**
 * Apply & Preview stores the Preview Settings section only: never a
 * template's status, its content or any other page setting.
 */
final class PreviewSettingsTest extends IntegrationTestCase
{
    private const META = '_elementor_page_settings';

    /** @var int[] */
    private array $posts = [];

    protected function tearDown(): void
    {
        try {
            foreach ($this->posts as $id) {
                wp_delete_post($id, true);
            }
        } finally {
            parent::tearDown();
        }
    }

    private function manager(): PreviewManager
    {
        return Container::instance()->make(PreviewManager::class);
    }

    private function post(): int
    {
        $id = wp_insert_post(['post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Preview target'], true);
        self::assertIsInt($id);
        $this->posts[] = $id;

        return $id;
    }

    public function test_a_draft_stays_a_draft(): void
    {
        $template = $this->documents->create('Draft single', 'single', 'draft');
        $target = $this->post();

        $result = $this->manager()->save_preview_settings([
            'post_id' => $template,
            'settings' => [SinglePostPreviewDocument::PREVIEW_POST => (string) $target],
        ]);

        self::assertSame([SinglePostPreviewDocument::PREVIEW_POST], $result['saved']);
        self::assertSame('draft', get_post_status($template));
        $settings = get_post_meta($template, self::META, true);
        self::assertSame((string) $target, $settings[SinglePostPreviewDocument::PREVIEW_POST]);
    }

    public function test_a_published_template_keeps_its_content_and_status(): void
    {
        $template = $this->documents->create('Published single', 'single', 'publish');
        $data = get_post_meta($template, '_elementor_data', true);
        $target = $this->post();

        $this->manager()->save_preview_settings([
            'post_id' => $template,
            'settings' => [SinglePostPreviewDocument::PREVIEW_POST => (string) $target],
        ]);

        self::assertSame('publish', get_post_status($template));
        self::assertSame($data, get_post_meta($template, '_elementor_data', true));
    }

    public function test_only_preview_keys_are_stored(): void
    {
        $template = $this->documents->create('Keys single', 'single', 'draft');
        $before = get_post_meta($template, self::META, true);
        $before = is_array($before) ? $before : [];

        $result = $this->manager()->save_preview_settings([
            'post_id' => $template,
            'settings' => [
                'post_status' => 'publish',
                'template' => 'elementor_canvas',
                'hide_title' => 'yes',
                SinglePostPreviewDocument::PREVIEW_POST => '<b>12</b>',
            ],
        ]);

        self::assertSame([SinglePostPreviewDocument::PREVIEW_POST], $result['saved']);
        $after = get_post_meta($template, self::META, true);
        self::assertSame('12', $after[SinglePostPreviewDocument::PREVIEW_POST]);
        foreach (['post_status', 'template', 'hide_title'] as $key) {
            self::assertSame($before[$key] ?? null, $after[$key] ?? null, $key);
        }
        self::assertSame('draft', get_post_status($template));
    }

    public function test_the_current_users_autosave_gets_the_same_settings(): void
    {
        $template = $this->documents->create('Autosaved single', 'single', 'publish');
        require_once ABSPATH . 'wp-admin/includes/post.php';
        $autosave = wp_create_post_autosave(['post_ID' => $template, 'post_title' => 'Autosaved single', 'post_content' => '', 'post_type' => 'elemacy_library']);
        self::assertIsInt($autosave);
        $target = $this->post();

        $this->manager()->save_preview_settings([
            'post_id' => $template,
            'settings' => [SinglePostPreviewDocument::PREVIEW_POST => (string) $target],
        ]);

        $settings = get_metadata('post', $autosave, self::META, true);
        self::assertSame((string) $target, $settings[SinglePostPreviewDocument::PREVIEW_POST]);
    }

    public function test_a_user_who_cannot_edit_is_refused(): void
    {
        $template = $this->documents->create('Guarded single', 'single', 'draft');
        $subscriber = wp_insert_user(['user_login' => 'elemacy_preview_sub_' . wp_generate_password(6, false), 'user_pass' => wp_generate_password(), 'role' => 'subscriber']);
        self::assertIsInt($subscriber);
        wp_set_current_user($subscriber);

        try {
            $this->manager()->save_preview_settings([
                'post_id' => $template,
                'settings' => [SinglePostPreviewDocument::PREVIEW_POST => '1'],
            ]);
            self::fail('A subscriber stored preview settings.');
        } catch (\Exception $exception) {
            self::assertSame('Access denied.', $exception->getMessage());
        } finally {
            require_once ABSPATH . 'wp-admin/includes/user.php';
            wp_delete_user($subscriber);
        }
    }

    public function test_a_page_that_is_not_a_template_is_refused(): void
    {
        $page = $this->documents->create('Plain page', 'section', 'draft');

        $this->expectException(\Exception::class);
        $this->manager()->save_preview_settings(['post_id' => $page, 'settings' => ['template' => 'elementor_canvas']]);
    }
}
