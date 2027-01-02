<?php

namespace Elemacy\Tests\Integration;

use Elemacy\Integrations\Acf\AcfFieldReader;
use Elemacy\Integrations\Acf\AcfRepeaterResolver;
use Elemacy\Modules\DynamicTags\Tags\Acf\AcfField;

require_once __DIR__ . '/IntegrationTestCase.php';

/**
 * A preview shows the page's ACF values when its latest revision has none, and
 * the revision's own values when ACF saved them there.
 */
final class AcfPreviewTest extends IntegrationTestCase
{
    private const GROUP = 'group_elemacy_acf_preview';

    private int $page = 0;

    /** @var array<string, mixed> */
    private array $request = [];

    private bool $was_preview = false;

    private int $user = 0;

    protected function setUp(): void
    {
        parent::setUp();
        if (!function_exists('acf_add_local_field_group')) {
            self::markTestSkipped('Requires ACF or Secure Custom Fields.');
        }
        $this->request = $_GET;
        $this->was_preview = (bool) $GLOBALS['wp_query']->is_preview;
        $this->user = get_current_user_id();
        acf_add_local_field_group([
            'key'      => self::GROUP,
            'title'    => 'Preview',
            'fields'   => [
                ['key' => 'field_elemacy_preview_note', 'label' => 'Note', 'name' => 'elemacy_preview_note', 'type' => 'text'],
                ['key' => 'field_elemacy_preview_rows', 'label' => 'Rows', 'name' => 'elemacy_preview_rows', 'type' => 'repeater', 'sub_fields' => [
                    ['key' => 'field_elemacy_preview_row_title', 'label' => 'Title', 'name' => 'title', 'type' => 'text'],
                ]],
            ],
            'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'page']]],
        ]);
        $page = wp_insert_post(['post_title' => 'ACF preview', 'post_status' => 'publish', 'post_type' => 'page']);
        self::assertIsInt($page);
        $this->page = $page;
        update_field('field_elemacy_preview_note', 'Saved on the page', $this->page);
    }

    protected function tearDown(): void
    {
        try {
            $_GET = $this->request;
            $GLOBALS['wp_query']->is_preview = $this->was_preview;
            wp_set_current_user($this->user);
            wp_reset_postdata();
            if ($this->page) {
                wp_delete_post($this->page, true);
            }
            if (function_exists('acf_remove_local_field_group')) {
                acf_remove_local_field_group(self::GROUP);
            }
        } finally {
            parent::tearDown();
        }
    }

    public function testARevisionWithoutAcfValuesShowsThePagesValues(): void
    {
        $revision = $this->revision();
        $this->preview();

        self::assertSame([], acf_get_meta($revision), 'The revision must hold no ACF values, as after an Elementor save.');
        self::assertSame('Saved on the page', (new AcfFieldReader())->get_field_value('elemacy_preview_note'));
        self::assertSame('Saved on the page', (new AcfFieldReader())->get_field_value('elemacy_preview_note', $this->page));
        self::assertSame('Saved on the page', $this->render_tag());
    }

    public function testARevisionWithAcfValuesShowsItsOwn(): void
    {
        update_field('field_elemacy_preview_note', 'Unsaved edit', $this->revision());
        $this->preview();

        self::assertSame('Unsaved edit', (new AcfFieldReader())->get_field_value('elemacy_preview_note'));
    }

    public function testAFieldClearedInTheRevisionStaysEmpty(): void
    {
        update_field('field_elemacy_preview_note', '', $this->revision());
        $this->preview();

        self::assertSame('', (new AcfFieldReader())->get_field_value('elemacy_preview_note'));
    }

    public function testARevisionRequestedByIdNeverReadsThePage(): void
    {
        $revision = $this->revision();
        $this->preview();

        self::assertSame($revision, acf_get_valid_post_id($revision));
        self::assertEmpty(get_field('elemacy_preview_note', $revision));
    }

    /** @group requires-acf-pro */
    public function testRepeaterRowsShowInAPreview(): void
    {
        update_field('field_elemacy_preview_rows', [['title' => 'One'], ['title' => 'Two']], $this->page);
        $this->revision();
        $this->preview();

        self::assertSame(['One', 'Two'], array_column(AcfRepeaterResolver::resolve('elemacy_preview_rows'), 'title'));
    }

    private function revision(): int
    {
        $revision = _wp_put_post_revision($this->page);
        self::assertIsInt($revision);

        return $revision;
    }

    /** A preview as WordPress serves it; Secure Custom Fields also checks the query and the viewer. */
    private function preview(): void
    {
        $GLOBALS['wp_query']->is_preview = true;
        wp_set_current_user((int) get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID'])[0]);
        $_GET['preview'] = 'true';
        $_GET['preview_id'] = (string) $this->page;
        $GLOBALS['post'] = get_post($this->page);
        setup_postdata($GLOBALS['post']);
    }

    private function render_tag(): string
    {
        $tag = new AcfField(['id' => 'acf0002', 'name' => 'elemacy-acf-field', 'settings' => ['field' => 'elemacy_preview_note']]);
        ob_start();
        try {
            $tag->render();
        } finally {
            $html = (string) ob_get_clean();
        }

        return $html;
    }
}
