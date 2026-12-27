<?php

namespace Elemacy\Tests\Integration;

use Elemacy\Integrations\Acf\AcfFieldReader;
use Elemacy\Modules\DynamicTags\Tags\Acf\AcfField;

require_once __DIR__ . '/IntegrationTestCase.php';

/**
 * The ACF Field tag prints a field's default on a post that never saved it,
 * and lets the author pick the field from the registered field groups.
 */
final class AcfFieldTagTest extends IntegrationTestCase
{
    private const GROUP = 'group_elemacy_acf_field_tag';

    /** @var list<int> */
    private array $posts = [];

    protected function setUp(): void
    {
        parent::setUp();
        if (!function_exists('acf_add_local_field_group')) {
            self::markTestSkipped('Requires ACF or Secure Custom Fields.');
        }
        acf_add_local_field_group([
            'key'      => self::GROUP,
            'title'    => 'Product info',
            'fields'   => [
                ['key' => 'field_elemacy_ship_note', 'label' => 'Shipping note', 'name' => 'elemacy_ship_note', 'type' => 'text', 'default_value' => 'Free shipping'],
                ['key' => 'field_elemacy_ship_tab', 'label' => 'A tab', 'name' => '', 'type' => 'tab'],
            ],
            'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'post']]],
        ]);
    }

    protected function tearDown(): void
    {
        try {
            foreach ($this->posts as $id) {
                wp_delete_post($id, true);
            }
            if (function_exists('acf_remove_local_field_group')) {
                acf_remove_local_field_group(self::GROUP);
            }
        } finally {
            parent::tearDown();
        }
    }

    public function testAPostThatNeverSavedTheFieldGetsItsDefault(): void
    {
        $post = $this->post('post');

        self::assertSame('Free shipping', (new AcfFieldReader())->get_field_value('elemacy_ship_note', $post));
    }

    public function testASavedEmptyValueStaysEmpty(): void
    {
        $post = $this->post('post');
        update_field('field_elemacy_ship_note', '', $post);

        self::assertSame('', (new AcfFieldReader())->get_field_value('elemacy_ship_note', $post));
    }

    public function testAPostTheGroupDoesNotApplyToGetsNoDefault(): void
    {
        $page = $this->post('page');

        self::assertEmpty((new AcfFieldReader())->get_field_value('elemacy_ship_note', $page));
    }

    public function testTheFieldSelectListsRegisteredFieldsByLabelUnderTheirGroup(): void
    {
        $groups = $this->tag([])->get_controls('field')['groups'];

        self::assertArrayHasKey('', $groups, 'A typed name stays possible.');
        self::assertSame(
            ['label' => 'Product info', 'options' => ['elemacy_ship_note' => 'Shipping note']],
            $groups['group:' . self::GROUP],
            'Text fields are listed by label; a tab is not.'
        );
    }

    public function testAPickedFieldAndAnOldTypedNameBothRender(): void
    {
        $post = $this->post('post');
        update_field('field_elemacy_ship_note', 'Ships tomorrow', $post);
        $GLOBALS['post'] = get_post($post);
        setup_postdata($GLOBALS['post']);

        try {
            self::assertSame('Ships tomorrow', $this->render(['field' => 'elemacy_ship_note']));
            self::assertSame('Ships tomorrow', $this->render(['key' => 'elemacy_ship_note']), 'A tag saved before the list existed keeps its typed name.');
        } finally {
            wp_reset_postdata();
        }
    }

    private function post(string $type): int
    {
        $id = wp_insert_post(['post_title' => 'ACF tag ' . $type, 'post_status' => 'publish', 'post_type' => $type]);
        self::assertIsInt($id);
        $this->posts[] = $id;

        return $id;
    }

    /** @param array<string, string> $settings */
    private function tag(array $settings): AcfField
    {
        return new AcfField(['id' => 'acf0001', 'name' => 'elemacy-acf-field', 'settings' => $settings]);
    }

    /** @param array<string, string> $settings */
    private function render(array $settings): string
    {
        ob_start();
        try {
            $this->tag($settings)->render();
        } finally {
            $html = (string) ob_get_clean();
        }

        return $html;
    }
}
