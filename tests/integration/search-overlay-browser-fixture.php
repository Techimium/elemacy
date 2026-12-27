<?php

/**
 * Real WordPress/Elementor fixture for tests/e2e/run-search-overlay.mjs (task
 * 7.2): one Elementor Canvas page holding focusable page content before and
 * after a Search widget with the Full Screen skin, so a test can prove focus
 * never reaches the page behind the overlay.
 *
 *   create             the page
 *   cleanup <manifest> removes exactly what create recorded
 */
try {
    require __DIR__ . '/bootstrap.php';

    $directory = dirname($elemacy_test_environment['root']);
    $command = $argv[1] ?? '';

    if ($command === 'create') {
        $administrator = get_user_by('login', 'elemacy_test_admin');
        wp_set_current_user($administrator->ID);
        update_option('elementor_element_cache_ttl', 'disable');

        $html = static fn (string $id, string $markup): array => [
            'id' => $id, 'elType' => 'widget', 'widgetType' => 'html', 'settings' => ['html' => $markup], 'elements' => [],
        ];
        $elements = [[
            'id' => 'soc0001', 'elType' => 'container', 'settings' => [], 'elements' => [
                $html('soh0001', '<a href="#before" id="so-before-link">Before link</a> <button type="button" id="so-before-button">Before button</button>'),
                ['id' => 'sow0001', 'elType' => 'widget', 'widgetType' => 'elemacy-search', 'settings' => ['skin' => 'full_screen'], 'elements' => []],
                // A classic search with default settings, for theme button styles.
                ['id' => 'sow0002', 'elType' => 'widget', 'widgetType' => 'elemacy-search', 'settings' => ['skin' => 'classic'], 'elements' => []],
                $html('soh0002', '<a href="#after" id="so-after-link">After link</a> <input type="text" id="so-after-input" aria-label="After field">'),
            ],
        ]];

        $document = Elementor\Plugin::instance()->documents->create('wp-page', [
            'post_type' => 'page', 'post_title' => 'Search overlay ' . bin2hex(random_bytes(3)), 'post_status' => 'draft',
        ]);
        elemacy_test_assert(!is_wp_error($document), 'Could not create the fixture page.');
        $id = (int) $document->get_main_id();
        update_post_meta($id, '_elemacy_fixture_environment', ELEMACY_INTEGRATION_TOKEN);
        update_post_meta($id, '_wp_page_template', 'elementor_canvas');
        elemacy_test_assert((bool) $document->save(['elements' => $elements, 'settings' => ['post_status' => 'publish']]), 'Could not save the fixture page.');

        $fixture = [
            'token' => ELEMACY_INTEGRATION_TOKEN, 'url' => get_permalink($id), 'owned_posts' => [$id],
            'manifest' => $directory . '/search-overlay-fixture-' . wp_generate_uuid4() . '.json',
        ];
        elemacy_test_assert((bool) file_put_contents($fixture['manifest'], wp_json_encode($fixture)), 'Cannot record fixture ownership.');
        chmod($fixture['manifest'], 0600);
        echo wp_json_encode($fixture) . "\n";
    } elseif ($command === 'cleanup') {
        $path = realpath($argv[2] ?? '');
        elemacy_test_assert($path && dirname($path) === $directory
            && preg_match('/\Asearch-overlay-fixture-[a-f0-9-]+\.json\z/', basename($path)), 'Refusing an unrelated fixture manifest.');
        $fixture = json_decode(file_get_contents($path), true);
        elemacy_test_assert(($fixture['token'] ?? '') === ELEMACY_INTEGRATION_TOKEN, 'Fixture belongs to another environment.');
        foreach (array_reverse($fixture['owned_posts'] ?? []) as $id) {
            $id = (int) $id;
            if (!$id || !get_post($id)) {
                continue;
            }
            elemacy_test_assert(get_post_meta($id, '_elemacy_fixture_environment', true) === ELEMACY_INTEGRATION_TOKEN, 'Refusing to delete an unowned post.');
            wp_delete_post($id, true);
            elemacy_test_assert(!get_post($id), 'Fixture cleanup failed for post ' . $id . '.');
        }
        delete_option('elementor_element_cache_ttl');
        unlink($path);
        echo "Search overlay browser fixture removed.\n";
    } else {
        throw new InvalidArgumentException('Use create or cleanup <fixture-manifest>.');
    }
} catch (Throwable $error) {
    fwrite(STDERR, 'Search overlay browser fixture failed: ' . $error->getMessage() . "\n");
    exit(1);
}
