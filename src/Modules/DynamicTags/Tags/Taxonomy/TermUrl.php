<?php
namespace Elemacy\Modules\DynamicTags\Tags\Taxonomy;

use Elemacy\Modules\DynamicTags\Services\Taxonomy;
use Elementor\Core\DynamicTags\Data_Tag;
use Elementor\Modules\DynamicTags\Module;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dynamic tag that supplies the archive URL of the current term.
 *
 * @since 1.0.0
 */
class TermUrl extends Data_Tag
{
    /**
     * Returns the Term URL tag's unique name.
     *
     * @since 1.0.0
     */
    public function get_name()
    {
        return 'elemacy-term-url';
    }

    /**
     * Returns the Term URL tag's title.
     *
     * @since 1.0.0
     */
    public function get_title()
    {
        return esc_html__('Term URL', 'elemacy');
    }

    /**
     * Returns the group the Term URL tag is listed under.
     *
     * @since 1.0.0
     */
    public function get_group()
    {
        return 'elemacy';
    }

    /**
     * Returns the control categories the Term URL tag can feed.
     *
     * @since 1.0.0
     */
    public function get_categories()
    {
        return [Module::URL_CATEGORY];
    }

    /**
     * Returns the current term's archive URL, or an empty string without one.
     *
     * @since 1.0.0
     */
    public function get_value(array $options = [])
    {
        $term = Taxonomy::get_current_term();

        if (!$term) {
            return '';
        }

        $link = get_term_link($term);

        return is_wp_error($link) ? '' : $link;
    }
}
