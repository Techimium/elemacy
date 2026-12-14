<?php
namespace Elemacy\Modules\DynamicTags\Tags\WooCommerce;

use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module;
use Elemacy\Modules\DynamicTags\Services\Woo;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dynamic tag that shows the SKU of the current product.
 *
 * @since 1.0.0
 */
class ProductSku extends Tag
{
    /**
     * Returns the Product SKU tag's unique name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-product-sku';
    }

    /**
     * Returns the Product SKU tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('Product SKU', 'elemacy');
    }

    /**
     * Returns the group the Product SKU tag is listed under.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy-woocommerce';
    }

    /**
     * Returns the control categories the Product SKU tag can feed.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::TEXT_CATEGORY];
    }

    /**
     * Prints the current product's SKU.
     *
     * @since 1.0.0
     */
    public function render()
    {
        $product = Woo::get_product();

        if (!$product) {
            return;
        }

        echo esc_html($product->get_sku());
    }
}
