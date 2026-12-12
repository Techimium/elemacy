<?php

namespace Elemacy\Modules\DynamicTags\Services;

defined('ABSPATH') || exit;

/**
 * WooCommerce helpers for dynamic tags.
 *
 * @since 1.0.0
 */
class Woo
{
    /**
     * Returns the product for a post ID or the current post, or null.
     *
     * @since 1.0.0
     */
    public static function get_product($post_id = null)
    {
        if (!function_exists('wc_get_product')) {
            return null;
        }

        $product = wc_get_product($post_id ? $post_id : get_the_ID());

        return $product instanceof \WC_Product ? $product : null;
    }
}
