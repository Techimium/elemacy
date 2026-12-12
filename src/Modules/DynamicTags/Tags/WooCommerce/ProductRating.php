<?php
namespace Elemacy\Modules\DynamicTags\Tags\WooCommerce;

use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module;
use Elemacy\Modules\DynamicTags\Services\Woo;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dynamic tag that shows the average rating of the current product.
 *
 * @since 1.0.0
 */
class ProductRating extends Tag
{
    /**
     * Returns the Product Rating tag's unique name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-product-rating';
    }

    /**
     * Returns the Product Rating tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('Product Rating', 'elemacy');
    }

    /**
     * Returns the group the Product Rating tag is listed under.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy-woocommerce';
    }

    /**
     * Returns the control categories the Product Rating tag can feed.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::TEXT_CATEGORY];
    }

    /**
     * Prints the current product's average rating as a number.
     *
     * @since 1.0.0
     */
    public function render()
    {
        $product = Woo::get_product();

        if (!$product) {
            return;
        }

        echo esc_html($product->get_average_rating());
    }
}
