<?php
namespace Elemacy\Modules\DynamicTags\Tags\WooCommerce;

use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module;
use Elemacy\Modules\DynamicTags\Services\Woo;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dynamic tag that shows the stock status of the current product.
 *
 * @since 1.0.0
 */
class ProductStock extends Tag
{
    /**
     * Returns the Product Stock tag's unique name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-product-stock';
    }

    /**
     * Returns the Product Stock tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('Product Stock', 'elemacy');
    }

    /**
     * Returns the group the Product Stock tag is listed under.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy-woocommerce';
    }

    /**
     * Returns the control categories the Product Stock tag can feed.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::TEXT_CATEGORY];
    }

    /**
     * Prints WooCommerce's stock availability HTML for the current product.
     *
     * @since 1.0.0
     */
    public function render()
    {
        $product = Woo::get_product();

        if (!$product) {
            return;
        }

        echo wp_kses_post(wc_get_stock_html($product));
    }
}
