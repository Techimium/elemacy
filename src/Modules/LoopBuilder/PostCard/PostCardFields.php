<?php

namespace Elemacy\Modules\LoopBuilder\PostCard;

defined('ABSPATH') || exit;

use Elemacy\Integrations\Acf\AcfFieldReader;
use WP_Post;

/**
 * Reads a custom field for display on a card: post meta or an ACF field, as
 * plain text, and nothing a visitor should not see.
 *
 * @since 1.0.0
 */
final class PostCardFields
{
    /**
     * Returns a custom field as text, or nothing for protected keys and locked posts.
     *
     * @since 1.0.0
     */
    public static function value(string $key, WP_Post $post): string
    {
        if ('' === $key || is_protected_meta($key, 'post') || post_password_required($post)) {
            return '';
        }

        return self::to_text((new AcfFieldReader())->get_field_value($key, $post->ID));
    }

    /**
     * Converts a field value to text, joining the scalar items of a list with commas.
     *
     * @since 1.0.0
     *
     * @param mixed $value
     */
    private static function to_text($value): string
    {
        if (is_scalar($value)) {
            return (string) $value;
        }
        if (is_array($value)) {
            return implode(', ', array_filter($value, 'is_scalar'));
        }

        return '';
    }
}
