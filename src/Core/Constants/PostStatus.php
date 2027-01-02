<?php

namespace Elemacy\Core\Constants;

defined('ABSPATH') || exit;

/**
 * Canonical WordPress post-status values used across the plugin. Use these
 * instead of bare string literals so status checks and query args stay
 * consistent and greppable.
 *
 * @since 1.0.0
 */
class PostStatus
{
    /**
     * Status of a published post.
     *
     * @since 1.0.0
     */
    public const PUBLISH = 'publish';
    /**
     * Status of a draft post.
     *
     * @since 1.0.0
     */
    public const DRAFT   = 'draft';

    /**
     * WP_Query pseudo-status meaning "every status except trash/auto-draft".
     * Valid only as a query argument, never as a stored post status.
     *
     * @since 1.0.0
     */
    public const ANY = 'any';
}
