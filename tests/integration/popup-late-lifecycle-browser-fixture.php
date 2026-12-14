<?php

/**
 * Real WordPress/Elementor fixture for the late-lifecycle-script case of
 * tests/e2e/run-elementor-lifecycle.mjs (task 7.5): a plain host post that
 * matches a popup holding Elemacy's Nav Menu (dropdown layout) and Form. The
 * popup's only trigger is a Page Load trigger with an hour's delay, so the runner
 * opens it itself, after it has loaded the lifecycle script late.
 *
 *   create             the menu, the popup and the host post
 *   cleanup <manifest> removes exactly what create recorded
 */
try {
    require __DIR__ . '/bootstrap.php';
    require_once __DIR__ . '/fixtures/LibraryDocument.php';

    $directory = dirname($elemacy_test_environment['root']);
    $command = $argv[1] ?? '';

    if ($command === 'create') {
        $administrator = get_user_by('login', 'elemacy_test_admin');
        wp_set_current_user($administrator->ID);
        // Element Cache would replace these widgets' output with a placeholder; orthogonal to this fixture.
        update_option('elementor_element_cache_ttl', 'disable');

        $documents = new Elemacy\Tests\Integration\Fixtures\LibraryDocument();
        $owned_posts = [];
        $menu_id = 0;

        try {
            $suffix = substr(wp_generate_uuid4(), 0, 8);
            $menu_id = wp_create_nav_menu('Late lifecycle menu ' . $suffix);
            elemacy_test_assert(!is_wp_error($menu_id), 'Could not create the fixture menu.');
            foreach (['Home', 'About'] as $title) {
                $item = wp_update_nav_menu_item($menu_id, 0, [
                    'menu-item-title' => $title, 'menu-item-url' => home_url('/' . strtolower($title) . '/'),
                    'menu-item-type' => 'custom', 'menu-item-status' => 'publish',
                ]);
                elemacy_test_assert(!is_wp_error($item), 'Could not create menu item ' . $title . '.');
            }

            $popup_elements = [
                ['id' => 'llc1001', 'elType' => 'widget', 'widgetType' => 'elemacy-nav-menu',
                    'settings' => ['menu' => wp_get_nav_menu_object($menu_id)->slug, 'layout' => 'dropdown'], 'elements' => []],
                ['id' => 'llc1002', 'elType' => 'widget', 'widgetType' => 'elemacy-form', 'settings' => [], 'elements' => []],
            ];
            $popup_id = $documents->create('Late lifecycle popup ' . $suffix, 'popup', 'publish', $popup_elements);
            $owned_posts[] = $popup_id;
            update_post_meta($popup_id, '_elemacy_popup_triggers', [['id' => 'fixture-late', 'type' => 'page_load', 'params' => ['delay' => 3600]]]);

            $host_id = wp_insert_post([
                'post_type' => 'post', 'post_status' => 'publish',
                'post_title' => 'Late lifecycle host ' . $suffix, 'post_content' => 'Plain content, no Elementor.',
                'meta_input' => ['_elemacy_fixture_environment' => ELEMACY_INTEGRATION_TOKEN],
            ], true);
            elemacy_test_assert(!is_wp_error($host_id), 'Could not create the fixture host.');
            $owned_posts[] = $host_id;

            $fixture = [
                'token' => ELEMACY_INTEGRATION_TOKEN, 'popup_id' => $popup_id, 'menu_id' => $menu_id,
                'url' => get_permalink($host_id), 'owned_posts' => $owned_posts,
                'manifest' => $directory . '/popup-late-lifecycle-fixture-' . wp_generate_uuid4() . '.json',
            ];
            elemacy_test_assert((bool) file_put_contents($fixture['manifest'], wp_json_encode($fixture)), 'Cannot record fixture ownership.');
            chmod($fixture['manifest'], 0600);
            echo wp_json_encode($fixture) . "\n";
        } catch (Throwable $error) {
            foreach (array_reverse($owned_posts) as $id) {
                wp_delete_post($id, true);
            }
            $documents->cleanup();
            if ($menu_id && !is_wp_error($menu_id)) {
                wp_delete_nav_menu($menu_id);
            }
            delete_option('elementor_element_cache_ttl');
            throw $error;
        }
    } elseif ($command === 'cleanup') {
        $path = realpath($argv[2] ?? '');
        elemacy_test_assert($path && dirname($path) === $directory
            && preg_match('/\Apopup-late-lifecycle-fixture-[a-f0-9-]+\.json\z/', basename($path)), 'Refusing an unrelated fixture manifest.');
        $fixture = json_decode(file_get_contents($path), true);
        elemacy_test_assert(($fixture['token'] ?? '') === ELEMACY_INTEGRATION_TOKEN, 'Fixture belongs to another environment.');
        foreach (array_reverse($fixture['owned_posts'] ?? []) as $id) {
            $id = (int) $id;
            if (!$id || !get_post($id)) {
                continue;
            }
            elemacy_test_assert(get_post_meta($id, '_elemacy_fixture_environment', true) === ELEMACY_INTEGRATION_TOKEN
                || get_post_type($id) === 'elemacy_library', 'Refusing to delete an unowned post.');
            wp_delete_post($id, true);
            elemacy_test_assert(!get_post($id), 'Fixture cleanup failed for post ' . $id . '.');
        }
        if (!empty($fixture['menu_id'])) {
            wp_delete_nav_menu((int) $fixture['menu_id']);
            elemacy_test_assert(!wp_get_nav_menu_object((int) $fixture['menu_id']), 'Fixture menu cleanup failed.');
        }
        delete_option('elementor_element_cache_ttl');
        unlink($path);
        echo "Late lifecycle browser fixture removed.\n";
    } else {
        throw new InvalidArgumentException('Use create or cleanup <fixture-manifest>.');
    }
} catch (Throwable $error) {
    fwrite(STDERR, 'Late lifecycle browser fixture failed: ' . $error->getMessage() . "\n");
    exit(1);
}
