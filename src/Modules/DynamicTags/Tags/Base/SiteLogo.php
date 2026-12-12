<?php
namespace Elemacy\Modules\DynamicTags\Tags\Base;

use Elementor\Core\DynamicTags\Data_Tag;
use Elementor\Modules\DynamicTags\Module;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

/**
 * Dynamic tag that supplies the site logo image.
 *
 * @since 1.0.0
 */
class SiteLogo extends Data_Tag
{
    /**
     * Returns the Site Logo tag's name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-site-logo';
    }

    /**
     * Returns the Site Logo tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('Site Logo', 'elemacy');
    }

    /**
     * Returns the panel group of the Site Logo tag.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the value categories of the Site Logo tag.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::IMAGE_CATEGORY];
    }

    /**
     * Returns the custom logo ID and URL, or a placeholder URL when none is set.
     *
     * @since 1.0.0
     */
    public function get_value(array $options = [])
    {
        $custom_logo_id = get_theme_mod('custom_logo');

        $image = $custom_logo_id ? wp_get_attachment_image_src($custom_logo_id, 'full') : false;

        if ($image) {
            $url = $image[0];
        } else {
            $url = ELEMACY_URL . 'assets/frontend/images/logo-placeholder.png';
        }

        return [
            'id' => $custom_logo_id,
            'url' => $url,
        ];
    }
}
