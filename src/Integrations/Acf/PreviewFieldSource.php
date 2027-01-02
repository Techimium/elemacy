<?php

namespace Elemacy\Integrations\Acf;

defined('ABSPATH') || exit;

/**
 * Keeps ACF values in page previews. ACF reads a previewed page's fields from
 * its latest revision, which holds ACF values only when ACF itself saved them.
 *
 * @since 1.0.0
 */
class PreviewFieldSource
{
    /**
     * Runs after ACF has replaced the page with its revision (priority 10).
     *
     * @since 1.0.0
     */
    private const PRIORITY = 20;

    /**
     * Stores whether the filter has already been attached.
     *
     * @since 1.0.0
     *
     * @var bool
     */
    private bool $registered = false;

    /**
     * Attaches this class's hooks. A second call does nothing.
     *
     * @since 1.0.0
     */
    public function register_hooks(): void
    {
        if ($this->registered) {
            return;
        }

        $this->registered = true;

        add_filter('acf/validate_post_id', [$this, 'resolve'], self::PRIORITY, 2);
    }

    /**
     * Returns the page's ID in place of a preview revision without ACF values.
     *
     * @since 1.0.0
     *
     * @param mixed $post_id   The ID ACF is about to read from.
     * @param mixed $requested What the caller asked ACF for; empty for the current post.
     * @return mixed
     */
    public function resolve($post_id, $requested)
    {
        if (!is_numeric($post_id) || $this->is_same_post($post_id, $requested)) {
            return $post_id;
        }

        $page_id = wp_is_post_revision((int) $post_id);

        if (!$page_id || $this->has_acf_values((int) $post_id)) {
            return $post_id;
        }

        return $page_id;
    }

    /**
     * Checks whether the caller asked for exactly this post.
     *
     * @since 1.0.0
     *
     * @param int|string $post_id
     * @param mixed      $requested
     */
    private function is_same_post($post_id, $requested): bool
    {
        $requested_id = $requested instanceof \WP_Post ? $requested->ID : $requested;

        return is_numeric($requested_id) && (int) $requested_id === (int) $post_id;
    }

    /**
     * Checks whether any ACF field is saved on the revision, an empty one
     * included. Without ACF's own reader the revision is left to ACF.
     *
     * @since 1.0.0
     */
    private function has_acf_values(int $revision_id): bool
    {
        return !function_exists('acf_get_meta') || !empty(acf_get_meta($revision_id));
    }
}
