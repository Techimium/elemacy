<?php

namespace Elemacy\Tests\Integration;

use Elemacy\Conditions\ConditionManager;
use Elemacy\Conditions\DTO\ConditionRuleDTO;
use Elemacy\Tests\Integration\Fixtures\RequestSimulator;

require_once __DIR__ . '/IntegrationTestCase.php';
require_once __DIR__ . '/fixtures/RequestSimulator.php';

/**
 * "Singular: All" covers posts and pages but leaves the pages WooCommerce
 * draws itself alone, as "All archives" leaves the shop alone.
 */
final class SingularConditionsTest extends IntegrationTestCase
{
    private RequestSimulator $request;

    /** @var int[] */
    private array $posts = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->request = new RequestSimulator();
    }

    protected function tearDown(): void
    {
        try {
            $this->request->restore();
            foreach ($this->posts as $id) {
                wp_delete_post($id, true);
            }
        } finally {
            parent::tearDown();
        }
    }

    private function content(string $type, string $title): int
    {
        $id = wp_insert_post(['post_type' => $type, 'post_status' => 'publish', 'post_title' => $title . ' ' . wp_generate_password(6, false)], true);
        self::assertIsInt($id);
        $this->posts[] = $id;

        return $id;
    }

    private function singular_matches(string $value): bool
    {
        return ConditionManager::instance()->get('singular/post_type')->check(
            ConditionRuleDTO::from_array(['type' => 'singular/post_type', 'value' => $value])
        );
    }

    public function testAllSingularCoversPostsAndPagesButLeavesProductsAlone(): void
    {
        // Registered like WooCommerce does, so the rule holds whether or not
        // WooCommerce itself is installed on the test site.
        $registered = !post_type_exists('product');
        if ($registered) {
            register_post_type('product', ['public' => true, 'label' => 'Products', 'rewrite' => ['slug' => 'elemacy-test-product']]);
        }

        try {
            $this->request->visit((string) get_permalink($this->content('post', 'Singular post')));
            self::assertTrue(is_singular('post'), 'Sanity: a post.');
            self::assertTrue($this->singular_matches(''), '"All" covers a post.');

            $this->request->visit((string) get_permalink($this->content('page', 'Singular page')));
            self::assertTrue(is_page(), 'Sanity: a page.');
            self::assertTrue($this->singular_matches(''), '"All" covers a page.');

            $this->request->visit((string) get_permalink($this->content('product', 'Singular product')));
            self::assertTrue(is_singular('product'), 'Sanity: a product.');
            self::assertFalse($this->singular_matches(''), '"All" does not take over a product page.');
            self::assertTrue($this->singular_matches('product'), 'A template that targets Products still matches it.');
        } finally {
            if ($registered) {
                $this->request->restore();
                unregister_post_type('product');
            }
        }
    }

    public function testAllSingularLeavesTheCartCheckoutAndAccountPagesAlone(): void
    {
        if (!function_exists('wc_get_page_id')) {
            self::markTestSkipped('Needs WooCommerce, which decides which pages are its cart, checkout and account.');
        }

        foreach (['cart', 'checkout', 'myaccount'] as $role) {
            $option = 'woocommerce_' . $role . '_page_id';
            $previous = get_option($option);
            $page = $this->content('page', 'Shop ' . $role);
            update_option($option, $page);

            try {
                $this->request->visit((string) get_permalink($page));
                self::assertTrue(is_page($page), 'Sanity: the ' . $role . ' page.');
                self::assertFalse($this->singular_matches(''), '"All" does not take over the ' . $role . ' page.');
                self::assertTrue($this->singular_matches('page'), 'A template that targets Pages still matches it.');
            } finally {
                update_option($option, $previous);
                $this->request->restore();
            }
        }
    }
}
