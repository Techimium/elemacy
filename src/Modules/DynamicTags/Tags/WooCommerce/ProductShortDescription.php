<?php
namespace Elemacy\Modules\DynamicTags\Tags\WooCommerce;

use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module;
use Elemacy\Modules\DynamicTags\Services\Woo;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dynamic tag that shows the short description of the current product.
 *
 * @since 1.0.0
 */
class ProductShortDescription extends Tag
{
    /**
     * Returns the Product Short Description tag's unique name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-product-short-description';
    }

    /**
     * Returns the Product Short Description tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('Product Short Description', 'elemacy');
    }

    /**
     * Returns the group the Product Short Description tag is listed under.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy-woocommerce';
    }

    /**
     * Returns the control categories the Product Short Description tag can feed.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::TEXT_CATEGORY];
    }

    /**
     * Prints the current product's short description as paragraphs.
     *
     * @since 1.0.0
     */
    public function render()
    {
        $product = Woo::get_product();

        if (!$product) {
            return;
        }

        echo wp_kses_post(wpautop($product->get_short_description()));
    }
}
