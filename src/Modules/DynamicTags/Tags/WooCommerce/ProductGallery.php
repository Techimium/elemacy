<?php
namespace Elemacy\Modules\DynamicTags\Tags\WooCommerce;

use Elementor\Core\DynamicTags\Data_Tag;
use Elementor\Modules\DynamicTags\Module;
use Elemacy\Modules\DynamicTags\Services\Woo;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dynamic tag that supplies the gallery images of the current product.
 *
 * @since 1.0.0
 */
class ProductGallery extends Data_Tag
{
    /**
     * Returns the Product Gallery tag's unique name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-product-gallery';
    }

    /**
     * Returns the Product Gallery tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('Product Gallery', 'elemacy');
    }

    /**
     * Returns the group the Product Gallery tag is listed under.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy-woocommerce';
    }

    /**
     * Returns the control categories the Product Gallery tag can feed.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::GALLERY_CATEGORY];
    }

    /**
     * Returns the current product's gallery image IDs as gallery data.
     *
     * @since 1.0.0
     */
    public function get_value(array $options = [])
    {
        $product = Woo::get_product();

        if (!$product) {
            return [];
        }

        $image_ids = $product->get_gallery_image_ids();

        return array_map(function ($id) {
            return ['id' => $id];
        }, $image_ids);
    }
}
