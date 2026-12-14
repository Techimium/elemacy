<?php

/**
 * Real WordPress/Elementor fixture for tests/e2e/run-responsive-settings.mjs:
 * one Canvas page with a Form per button alignment and a Search per size, plus
 * one of each whose value differs per device.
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

        $widget = static fn (string $class, string $type, array $settings): array => [
            'id' => substr(md5($class), 0, 7), 'elType' => 'widget', 'widgetType' => $type,
            'settings' => ['_css_classes' => $class] + $settings, 'elements' => [],
        ];
        $widgets = [
            $widget('rs-button-devices', 'elemacy-form', ['button_align' => 'stretch', 'button_align_tablet' => 'center', 'button_align_mobile' => 'start']),
            $widget('rs-button-default', 'elemacy-form', []),
            $widget('rs-size-devices', 'elemacy-search', ['size' => 'md', 'size_tablet' => 'xs', 'size_mobile' => 'xl']),
            $widget('rs-size-default', 'elemacy-search', []),
            $widget('rs-size-minimal', 'elemacy-search', ['skin' => 'minimal', 'size' => 'lg', 'size_mobile' => 'sm']),
        ];
        foreach (['start', 'center', 'end', 'stretch'] as $align) {
            $widgets[] = $widget('rs-button-' . $align, 'elemacy-form', ['button_align' => $align]);
        }
        foreach (['xs', 'sm', 'md', 'lg', 'xl'] as $size) {
            $widgets[] = $widget('rs-size-' . $size, 'elemacy-search', ['size' => $size]);
        }
        $elements = [['id' => 'rsc0001', 'elType' => 'container', 'settings' => [], 'elements' => $widgets]];

        $document = Elementor\Plugin::instance()->documents->create('wp-page', [
            'post_type' => 'page', 'post_title' => 'Responsive settings ' . bin2hex(random_bytes(3)), 'post_status' => 'draft',
        ]);
        elemacy_test_assert(!is_wp_error($document), 'Could not create the fixture page.');
        $id = (int) $document->get_main_id();
        update_post_meta($id, '_elemacy_fixture_environment', ELEMACY_INTEGRATION_TOKEN);
        update_post_meta($id, '_wp_page_template', 'elementor_canvas');
        elemacy_test_assert((bool) $document->save(['elements' => $elements, 'settings' => ['post_status' => 'publish']]), 'Could not save the fixture page.');

        $fixture = [
            'token' => ELEMACY_INTEGRATION_TOKEN, 'url' => get_permalink($id), 'owned_posts' => [$id],
            'manifest' => $directory . '/responsive-settings-fixture-' . wp_generate_uuid4() . '.json',
        ];
        elemacy_test_assert((bool) file_put_contents($fixture['manifest'], wp_json_encode($fixture)), 'Cannot record fixture ownership.');
        chmod($fixture['manifest'], 0600);
        echo wp_json_encode($fixture) . "\n";
    } elseif ($command === 'cleanup') {
        $path = realpath($argv[2] ?? '');
        elemacy_test_assert($path && dirname($path) === $directory
            && preg_match('/\Aresponsive-settings-fixture-[a-f0-9-]+\.json\z/', basename($path)), 'Refusing an unrelated fixture manifest.');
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
        echo "Responsive settings browser fixture removed.\n";
    } else {
        throw new InvalidArgumentException('Use create or cleanup <fixture-manifest>.');
    }
} catch (Throwable $error) {
    fwrite(STDERR, 'Responsive settings browser fixture failed: ' . $error->getMessage() . "\n");
    exit(1);
}
