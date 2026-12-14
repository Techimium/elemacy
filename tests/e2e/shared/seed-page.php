<?php

/**
 * Journey seeding for the widget journeys: an Elementor page written straight to the database, and an ACF
 * Pro gallery field with images on a page. Everything is owned by the run author, so the guarded
 * journey-fixture cleanup removes it with the author. Usage:
 *   php seed-page.php page <manifest> <elements.json>
 *   php seed-page.php acf-gallery <manifest>
 * Prints one JSON object; acf-gallery prints {"skip": "..."} when ACF Pro's gallery field is missing.
 */
try {
    require dirname(__DIR__, 2) . '/integration/bootstrap.php';
    $directory = dirname(realpath((string) getenv('ELEMACY_TEST_ENV')));
    $command = $argv[1] ?? '';
    $path = realpath($argv[2] ?? '');
    elemacy_test_assert($path && dirname($path) === $directory
        && preg_match('/\Ajourney-fixture-[a-f0-9-]+\.json\z/', basename($path)), 'Refusing an unrelated journey manifest.');
    $fixture = json_decode(file_get_contents($path), true);
    elemacy_test_assert(($fixture['environment_token'] ?? '') === ELEMACY_INTEGRATION_TOKEN, 'Wrong journey environment.');
    $owner = (int) $fixture['user'];
    $run = substr(basename($path, '.json'), strlen('journey-fixture-'), 8);

    $insert_page = static function (string $title, string $data) use ($owner): int {
        $page = wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_author' => $owner]);
        elemacy_test_assert(!is_wp_error($page) && $page > 0, 'Cannot create the journey page.');
        update_post_meta($page, '_elementor_edit_mode', 'builder');
        update_post_meta($page, '_elementor_template_type', 'wp-page');
        update_post_meta($page, '_elementor_version', defined('ELEMENTOR_VERSION') ? ELEMENTOR_VERSION : '');
        update_post_meta($page, '_elementor_data', wp_slash($data));
        return (int) $page;
    };

    if ($command === 'page') {
        $elements = file_get_contents((string) ($argv[3] ?? ''));
        elemacy_test_assert(is_array(json_decode((string) $elements, true)), 'The elements file must hold a JSON array.');
        $page = $insert_page('Journey Seed ' . $run, $elements);
        echo wp_json_encode(['page' => ['id' => $page, 'url' => get_permalink($page), 'edit' => admin_url('post.php?post=' . $page . '&action=elementor')]]);
    } elseif ($command === 'acf-gallery') {
        if (!function_exists('acf_is_field_type') || !acf_is_field_type('gallery') || !function_exists('acf_import_field_group')) {
            echo wp_json_encode(['skip' => 'Requires ACF Pro (the gallery field type); provision with --acf-plugin pointing at ACF Pro.']);
            exit(0);
        }
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        $ids = [];
        foreach ([1, 2, 3] as $n) {
            $file = wp_upload_bits('journey-gallery-' . $run . '-' . $n . '.png', null, $png);
            elemacy_test_assert(empty($file['error']), 'Cannot store a gallery image: ' . ($file['error'] ?? ''));
            $id = wp_insert_attachment(['post_mime_type' => 'image/png', 'post_title' => 'Journey gallery ' . $n, 'post_status' => 'inherit', 'post_author' => $owner], $file['file']);
            elemacy_test_assert($id > 0, 'Cannot create a gallery attachment.');
            wp_update_attachment_metadata($id, wp_generate_attachment_metadata($id, $file['file']));
            $ids[] = (int) $id;
        }
        $name = 'journey_gallery_' . $run;
        $group = acf_import_field_group([
            'key' => 'group_journey_gallery_' . $run, 'title' => 'Journey gallery ' . $run,
            'fields' => [['key' => 'field_journey_gallery_' . $run, 'name' => $name, 'label' => 'Journey gallery', 'type' => 'gallery', 'return_format' => 'array']],
            'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'page']]],
        ]);
        $group_id = (int) ($group['ID'] ?? 0);
        elemacy_test_assert($group_id > 0, 'Could not store the gallery field group.');
        // Owned by the run author, with its fields, so the guarded cleanup removes them.
        $owned = array_merge([$group_id], get_posts(['post_type' => 'acf-field', 'post_parent' => $group_id, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids']));
        foreach ($owned as $post_id) {
            wp_update_post(['ID' => $post_id, 'post_author' => $owner]);
        }
        $page = $insert_page('Journey ACF Gallery ' . $run, '[]');
        update_field('field_journey_gallery_' . $run, $ids, $page);
        echo wp_json_encode(['field' => $name, 'attachments' => $ids, 'filenames' => array_map(static fn ($n) => 'journey-gallery-' . $run . '-' . $n, [1, 2, 3]),
            'page' => ['id' => $page, 'url' => get_permalink($page), 'edit' => admin_url('post.php?post=' . $page . '&action=elementor')]]);
    } else {
        throw new InvalidArgumentException('Use page or acf-gallery <manifest>.');
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
