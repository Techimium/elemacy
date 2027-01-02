<?php

/**
 * Which post ACF reads from in a preview. run.php runs this in its own process, so the
 * WordPress and ACF functions stubbed here never change what other checks see. Prints one
 * JSON object of check name => passed.
 */

require __DIR__ . '/bootstrap.php';

/** Post 52 has two revisions: 60 saved by Elementor, 61 saved with ACF values. */
$GLOBALS['__revisions'] = [60 => 52, 61 => 52];
$GLOBALS['__acf_meta'] = [52 => ['title' => 'Page'], 60 => [], 61 => ['title' => 'Unsaved edit']];

function wp_is_post_revision($post)
{
    return $GLOBALS['__revisions'][(int) $post] ?? false;
}

$source = new \Elemacy\Integrations\Acf\PreviewFieldSource();
$source->register_hooks();
$read_from = static fn($resolved, $requested) => apply_filters('acf/validate_post_id', $resolved, $requested);

$results = [];
$results['without ACF a revision is left as it is'] = 60 === $read_from(60, 52);

// Declared inside a condition, so it does not exist until this line.
if (!function_exists('acf_get_meta')) {
    function acf_get_meta($post_id)
    {
        return $GLOBALS['__acf_meta'][$post_id] ?? [];
    }
}

$results['a preview revision without ACF values reads from its page'] = 52 === $read_from(60, 52);
$results['so does one ACF resolved from the current post'] = 52 === $read_from(60, false);
$results['a preview revision with ACF values is read'] = 61 === $read_from(61, 52);
$results['a revision asked for by ID is read'] = 60 === $read_from(60, 60) && 60 === $read_from(60, '60');
$revision = new \WP_Post(60);
$results['a revision asked for as a post object is read'] = 60 === $read_from(60, $revision);
$results['the page itself is read as it is'] = 52 === $read_from(52, 52);
$results['options pages, terms and users are left as they are'] = 'options' === $read_from('options', 'option')
    && 'term_60' === $read_from('term_60', 'term_60')
    && 'user_60' === $read_from('user_60', false);

echo json_encode($results);
