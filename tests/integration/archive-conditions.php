<?php

namespace Elemacy\Tests\Integration;

use Elemacy\Conditions\ConditionManager;
use Elemacy\Conditions\DTO\ConditionRuleDTO;
use Elemacy\Tests\Integration\Fixtures\RequestSimulator;

require_once __DIR__ . '/IntegrationTestCase.php';
require_once __DIR__ . '/fixtures/RequestSimulator.php';

/**
 * "Post Type Archive" decides from the archive WordPress actually queried,
 * never from whichever post it lists first.
 */
final class ArchiveConditionsTest extends IntegrationTestCase
{
    private const BOOK = 'elemacy_test_book';
    private const SHARED = 'elemacy_test_topic';
    private const GENRE = 'elemacy_test_genre';

    private RequestSimulator $request;
    /** @var int[] */
    private array $posts = [];
    /** @var array<int, string> term id => taxonomy */
    private array $terms = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->request = new RequestSimulator();
        register_post_type(self::BOOK, ['public' => true, 'has_archive' => true, 'label' => 'Books']);
        register_taxonomy(self::GENRE, [self::BOOK], ['public' => true, 'query_var' => true]);
        register_taxonomy(self::SHARED, ['post', self::BOOK], ['public' => true, 'query_var' => true]);
    }

    protected function tearDown(): void
    {
        try {
            $this->request->restore();
            foreach ($this->posts as $id) {
                wp_delete_post($id, true);
            }
            foreach ($this->terms as $id => $taxonomy) {
                wp_delete_term($id, $taxonomy);
            }
            unregister_taxonomy(self::SHARED);
            unregister_taxonomy(self::GENRE);
            unregister_post_type(self::BOOK);
        } finally {
            parent::tearDown();
        }
    }

    private function term(string $taxonomy, string $name): int
    {
        $term = wp_insert_term($name . ' ' . wp_generate_password(6, false), $taxonomy);
        self::assertIsArray($term);
        $this->terms[(int) $term['term_id']] = $taxonomy;

        return (int) $term['term_id'];
    }

    private function post(string $type, ?int $term = null, string $taxonomy = '', string $date = ''): int
    {
        $id = wp_insert_post(array_filter([
            'post_type' => $type, 'post_status' => 'publish', 'post_title' => 'Archive condition ' . $type, 'post_date' => $date,
        ]), true);
        self::assertIsInt($id);
        $this->posts[] = $id;
        if (null !== $term) {
            wp_set_object_terms($id, [$term], $taxonomy);
        }

        return $id;
    }

    private function archive_matches(string $value): bool
    {
        return ConditionManager::instance()->get('archive/post_type')->check(
            ConditionRuleDTO::from_array(['type' => 'archive/post_type', 'value' => $value])
        );
    }

    public function testASharedTaxonomyArchiveBelongsToPostsWhateverItsNewestItemIs(): void
    {
        $topic = $this->term(self::SHARED, 'Shared topic');
        $this->post('post', $topic, self::SHARED, '2020-01-01 00:00:00');
        $this->post(self::BOOK, $topic, self::SHARED);

        $this->request->visit((string) get_term_link($topic, self::SHARED));

        self::assertSame(self::BOOK, get_post_type(), 'Sanity: the newest item listed is a book.');
        self::assertTrue($this->archive_matches('post'), '"Posts" still matches a taxonomy registered for posts.');
        self::assertTrue($this->archive_matches(self::BOOK), 'The book post type matches it too.');
    }

    public function testACustomPostTypesOwnTaxonomyArchiveBelongsToIt(): void
    {
        $genre = $this->term(self::GENRE, 'Genre');
        $this->post(self::BOOK, $genre, self::GENRE);

        $this->request->visit((string) get_term_link($genre, self::GENRE));

        self::assertTrue(is_tax(self::GENRE), 'Sanity: a genre archive.');
        self::assertTrue($this->archive_matches(self::BOOK));
        self::assertFalse($this->archive_matches('post'), 'A taxonomy registered only for books is not a Posts archive.');
    }

    public function testAnAuthorArchiveBelongsToPostsOnly(): void
    {
        $this->post('post');

        $this->request->visit((string) get_author_posts_url(get_current_user_id()));

        self::assertTrue(is_author(), 'Sanity: an author archive.');
        self::assertTrue($this->archive_matches('post'));
        self::assertFalse($this->archive_matches(self::BOOK));
    }

    public function testTheValuesOfferPostTypesWithArchivesAndLabelTheAllChoice(): void
    {
        $values = ConditionManager::instance()->get('archive/post_type')->get_sub_values();
        $offered = array_column(array_filter($values, static fn (array $v): bool => empty($v['hidden'])), 'label', 'value');
        $hidden = array_column(array_filter($values, static fn (array $v): bool => !empty($v['hidden'])), 'value');

        self::assertSame('', $values[0]['value'], 'The All choice comes first.');
        self::assertSame('All archives (blog, categories, tags, dates, authors)', $values[0]['label']);
        self::assertArrayHasKey('post', $offered);
        self::assertArrayHasKey(self::BOOK, $offered, 'A type with an archive is offered.');
        self::assertArrayNotHasKey('page', $offered, 'Pages have no archive.');
        self::assertContains('page', $hidden, 'Pages stay known, for rules saved earlier.');
    }

    public function testARuleSavedForPagesKeepsItsLabelAndBehaviour(): void
    {
        $rule = ConditionRuleDTO::from_array(['id' => 'r1', 'type' => 'archive/post_type', 'operator' => 'include', 'value' => 'page']);
        $summary = (new \Elemacy\Modules\ThemeBuilder\Services\TemplateDisplaySummary())->describe(0, 'archive', 'draft', [$rule]);

        self::assertStringEndsWith(': Page', $summary['summary'][0]);

        $this->request->visit('/?post_type=page');
        self::assertFalse(ConditionManager::instance()->get('archive/post_type')->check($rule), 'As before, no page archive matches.');
    }

    public function testAllArchivesLeavesWooCommerceProductArchivesAlone(): void
    {
        // Registered like WooCommerce does, so the rule holds whether or not
        // WooCommerce itself is installed on the test site.
        $registered = !post_type_exists('product');
        if ($registered) {
            register_post_type('product', ['public' => true, 'has_archive' => 'elemacy-test-shop', 'label' => 'Products']);
            register_taxonomy('product_cat', ['product'], ['public' => true, 'query_var' => true, 'rewrite' => ['slug' => 'elemacy-test-product-category']]);
        }

        try {
            $category = $this->term('product_cat', 'Shirts');
            $this->post('product', $category, 'product_cat');

            $this->request->visit((string) get_post_type_archive_link('product'));
            self::assertTrue(is_post_type_archive('product'), 'Sanity: the shop.');
            self::assertFalse($this->archive_matches(''), '"All archives" does not take over the shop.');
            self::assertTrue($this->archive_matches('product'), 'A template that targets Products still matches it.');

            $this->request->visit((string) get_term_link($category, 'product_cat'));
            self::assertTrue(is_tax('product_cat'), 'Sanity: a product category.');
            self::assertFalse($this->archive_matches(''), '"All archives" does not take over a product category.');
            self::assertTrue($this->archive_matches('product'));

            $news = wp_insert_term('Blog news ' . wp_generate_password(6, false), 'category');
            self::assertIsArray($news);
            $this->terms[(int) $news['term_id']] = 'category';
            $this->post('post', (int) $news['term_id'], 'category');
            $this->request->visit((string) get_term_link((int) $news['term_id'], 'category'));
            self::assertTrue(is_category(), 'Sanity: a blog category.');
            self::assertTrue($this->archive_matches(''), '"All archives" still covers blog categories.');
        } finally {
            if ($registered) {
                $this->request->restore();
                foreach (array_keys($this->terms, 'product_cat', true) as $id) {
                    wp_delete_term($id, 'product_cat');
                    unset($this->terms[$id]);
                }
                unregister_taxonomy('product_cat');
                unregister_post_type('product');
            }
        }
    }
}
