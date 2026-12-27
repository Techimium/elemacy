<?php

namespace Elemacy\Tests\Integration;

use Elemacy\Conditions\ConditionRepository;
use Elemacy\Http\Route;

require_once __DIR__ . '/IntegrationTestCase.php';

/**
 * Changing a template's type through the REST API keeps the rules the new
 * type offers and, when none of them includes anything, gives it the new
 * type's default conditions instead of leaving it shown nowhere.
 */
final class TemplateTypeChangeTest extends IntegrationTestCase
{
    /** @var int[] */
    private array $templates = [];

    protected function tearDown(): void
    {
        try {
            foreach ($this->templates as $id) {
                wp_delete_post($id, true);
            }
        } finally {
            parent::tearDown();
        }
    }

    private function template(string $type, array $rules): int
    {
        $id = $this->documents->create('Type change ' . $type, $type, 'draft');
        $this->templates[] = $id;
        (new ConditionRepository())->save($id, $rules);

        return $id;
    }

    private function put(int $id, array $body): \WP_REST_Response
    {
        $server = rest_get_server();
        if (!isset($server->get_routes()['/elemacy/v1/theme-builder/templates'])) {
            foreach (Route::get_routes() as $route) {
                $route->register();
            }
        }

        $request = new \WP_REST_Request('PUT', '/elemacy/v1/theme-builder/templates/' . $id);
        $request->set_header('X-WP-Nonce', wp_create_nonce('wp_rest'));
        $request->set_header('Content-Type', 'application/json');
        $request->set_body(wp_json_encode($body + ['title' => get_the_title($id)]));
        $response = $server->dispatch($request);
        self::assertSame(200, $response->get_status(), wp_json_encode($response->get_data()));

        return $response;
    }

    /** @return array<int, array{type: string, operator: string, value: mixed}> */
    private function stored(int $id): array
    {
        return array_map(
            static fn ($rule): array => ['type' => $rule->type, 'operator' => $rule->operator, 'value' => $rule->value],
            (new ConditionRepository())->get($id)
        );
    }

    public function test_archive_rules_become_search_results_when_the_type_becomes_search(): void
    {
        $rules = [['id' => 'cond_a', 'type' => 'archive/post_type', 'operator' => 'include', 'value' => '']];
        $id = $this->template('archive', $rules);

        $this->put($id, ['type' => 'search', 'conditions' => $rules]);

        self::assertSame([['type' => 'search/all', 'operator' => 'include', 'value' => '']], $this->stored($id));
    }

    public function test_rules_the_new_type_offers_are_kept(): void
    {
        $rules = [
            ['id' => 'cond_a', 'type' => 'general/entire_site', 'operator' => 'include', 'value' => ''],
            ['id' => 'cond_b', 'type' => 'general/front_page', 'operator' => 'exclude', 'value' => ''],
        ];
        $id = $this->template('header', $rules);

        $this->put($id, ['type' => 'footer', 'conditions' => $rules]);

        self::assertSame([
            ['type' => 'general/entire_site', 'operator' => 'include', 'value' => ''],
            ['type' => 'general/front_page', 'operator' => 'exclude', 'value' => ''],
        ], $this->stored($id));
    }

    public function test_a_mix_keeps_offered_rules_and_drops_the_rest(): void
    {
        $rules = [
            ['id' => 'cond_a', 'type' => 'archive/author', 'operator' => 'include', 'value' => ''],
            ['id' => 'cond_b', 'type' => 'general/entire_site', 'operator' => 'include', 'value' => ''],
        ];
        $id = $this->template('archive', $rules);

        $this->put($id, ['type' => 'single', 'conditions' => $rules]);

        $stored = $this->stored($id);
        self::assertNotContains(['type' => 'archive/author', 'operator' => 'include', 'value' => ''], $stored);
        self::assertNotSame([], $stored, 'A Single template is not left shown nowhere.');
    }

    public function test_a_404_template_stores_no_conditions(): void
    {
        $rules = [['id' => 'cond_a', 'type' => 'archive/post_type', 'operator' => 'include', 'value' => '']];
        $id = $this->template('archive', $rules);

        $this->put($id, ['type' => '404', 'conditions' => $rules]);

        self::assertSame([], $this->stored($id));
    }

    public function test_saving_without_a_type_change_stores_the_request_as_it_is(): void
    {
        $id = $this->template('archive', [['id' => 'cond_a', 'type' => 'archive/post_type', 'operator' => 'include', 'value' => '']]);

        $this->put($id, ['type' => 'archive', 'conditions' => []]);

        self::assertSame([], $this->stored($id), 'Removing every rule on purpose is still allowed.');
    }
}
