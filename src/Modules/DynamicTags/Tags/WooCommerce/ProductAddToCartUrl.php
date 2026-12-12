<?php
namespace Elemacy\Modules\DynamicTags\Tags\WooCommerce;

use Elementor\Core\DynamicTags\Data_Tag;
use Elementor\Modules\DynamicTags\Module;
use Elemacy\Modules\DynamicTags\Services\Woo;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dynamic tag that supplies the add to cart URL of the current product.
 *
 * @since 1.0.0
 */
class ProductAddToCartUrl extends Data_Tag
{
    /**
     * Returns the Product Add To Cart URL tag's unique name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-product-add-to-cart-url';
    }

    /**
     * Returns the Product Add To Cart URL tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('Product Add To Cart URL', 'elemacy');
    }

    /**
     * Returns the group the Product Add To Cart URL tag is listed under.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy-woocommerce';
    }

    /**
     * Returns the control categories the Product Add To Cart URL tag can feed.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::URL_CATEGORY];
    }

    /**
     * Returns the current product's add to cart URL, or an empty string.
     *
     * @since 1.0.0
     */
    public function get_value(array $options = [])
    {
        $product = Woo::get_product();

        if (!$product) {
            return '';
        }

        return $product->add_to_cart_url();
    }
}
