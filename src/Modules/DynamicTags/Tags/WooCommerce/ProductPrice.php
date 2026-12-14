<?php
namespace Elemacy\Modules\DynamicTags\Tags\WooCommerce;

use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module;
use Elemacy\Modules\DynamicTags\Services\Woo;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dynamic tag that shows the price of the current product.
 *
 * @since 1.0.0
 */
class ProductPrice extends Tag
{
    /**
     * Returns the Product Price tag's unique name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-product-price';
    }

    /**
     * Returns the Product Price tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('Product Price', 'elemacy');
    }

    /**
     * Returns the group the Product Price tag is listed under.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy-woocommerce';
    }

    /**
     * Returns the control categories the Product Price tag can feed.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::TEXT_CATEGORY];
    }

    /**
     * Prints the current product's price HTML.
     *
     * @since 1.0.0
     */
    public function render()
    {
        $product = Woo::get_product();

        if (!$product) {
            return;
        }

        echo wp_kses_post($product->get_price_html());
    }
}
