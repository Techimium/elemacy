<?php
namespace Elemacy\Modules\DynamicTags\Tags\Base;

use Elementor\Modules\DynamicTags\Module;
use Elementor\Controls_Manager;
use Elementor\Core\DynamicTags\Data_Tag;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

/**
 * Dynamic tag that supplies the post's featured image.
 *
 * @since 1.0.0
 */
class PostFeaturedImage extends Data_Tag
{
    /**
     * Returns the Featured Image tag's name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-post-featured-image';
    }

    /**
     * Returns the panel group of the Featured Image tag.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the value categories of the Featured Image tag.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [
            Module::IMAGE_CATEGORY,
            Module::MEDIA_CATEGORY,
        ];
    }

    /**
     * Returns the Featured Image tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('Featured Image', 'elemacy');
    }

    /**
     * Returns the featured image ID and URL, or the fallback image.
     *
     * @since 1.0.0
     */
    public function get_value(array $options = [])
    {
        $thumbnail_id = get_post_thumbnail_id();

        $src = $thumbnail_id ? wp_get_attachment_image_src($thumbnail_id, 'full') : false;

        if ($src) {
            $image_data = [
                'id' => $thumbnail_id,
                'url' => $src[0],
            ];
        } else {
            $image_data = $this->get_settings('fallback');
        }

        return $image_data;
    }

    /**
     * Registers the Featured Image tag's fallback image control.
     *
     * @since 1.0.0
     */
    protected function register_controls()
    {
        $this->add_control(
            'fallback',
            [
                'label' => esc_html__('Fallback', 'elemacy'),
                'type' => Controls_Manager::MEDIA,
            ]
        );
    }
}
